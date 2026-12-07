<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Throwable;

class NodeMetricsService
{
    public const ACTIVE_THRESHOLD_SECONDS = 30;

    public const WINDOW_MINUTES = 60;

    private const KNOWN_NODES_KEY = 'metrics:known_nodes';

    /**
     * Catat satu request pada node saat ini di cache store bersama.
     */
    public function recordRequest(string $node, ?CarbonInterface $at = null): void
    {
        $now = ($at ?? now())->copy();
        $node = trim($node) !== '' ? trim($node) : 'app';

        $this->registerKnownNode($node);

        $startedAt = $this->detectProcessStartedAt($node, $now->timestamp);

        Cache::put(
            $this->heartbeatKey($node),
            [
                'last_seen' => $now->timestamp,
                'started_at' => $startedAt,
            ],
            $now->copy()->addDays(7),
        );

        $this->incrementSharedCounter(
            $this->totalKey($node),
            $now->copy()->addDays(30),
        );

        $this->incrementSharedCounter(
            $this->minuteKey($node, $now),
            $now->copy()->addMinutes(self::WINDOW_MINUTES + 15),
        );
    }

    /**
     * Ambil snapshot seluruh node yang pernah terlihat beserta histori 60 menit.
     *
     * @return list<array{
     *     name: string,
     *     is_current: bool,
     *     active: bool,
     *     status_label: string,
     *     last_seen_timestamp: int|null,
     *     last_seen_iso: string|null,
     *     last_seen_human: string,
     *     seconds_ago: int|null,
     *     total_requests: int,
     *     current_rpm: int,
     *     peak_rpm: int,
     *     uptime_seconds: int|null,
     *     uptime_human: string,
     *     per_minute: list<array{label: string, count: int}>
     * }>
     */
    public function snapshot(string $currentNode, ?CarbonInterface $now = null): array
    {
        $now = ($now ?? now())->copy();
        $currentNode = trim($currentNode) !== '' ? trim($currentNode) : 'app';

        $knownNodes = Cache::get(self::KNOWN_NODES_KEY, []);
        if (! is_array($knownNodes)) {
            $knownNodes = [];
        }

        if (! in_array($currentNode, $knownNodes, true)) {
            $knownNodes[] = $currentNode;
        }

        $knownNodes = array_values(array_unique(array_filter(array_map('strval', $knownNodes))));
        sort($knownNodes);

        if ($knownNodes === []) {
            return [];
        }

        $minuteSlots = [];
        for ($i = self::WINDOW_MINUTES - 1; $i >= 0; $i--) {
            $minuteSlots[] = $now->copy()->subMinutes($i);
        }

        $keysToFetch = [];
        foreach ($knownNodes as $node) {
            $keysToFetch[] = $this->heartbeatKey($node);
            $keysToFetch[] = $this->totalKey($node);
            foreach ($minuteSlots as $slot) {
                $keysToFetch[] = $this->minuteKey($node, $slot);
            }
        }

        $values = Cache::many($keysToFetch);

        $result = [];
        foreach ($knownNodes as $node) {
            $heartbeat = $values[$this->heartbeatKey($node)] ?? null;
            $lastSeenTs = is_array($heartbeat) && isset($heartbeat['last_seen'])
                ? (int) $heartbeat['last_seen']
                : null;
            $startedAtTs = is_array($heartbeat) && isset($heartbeat['started_at'])
                ? (int) $heartbeat['started_at']
                : null;

            $secondsAgo = $lastSeenTs !== null ? max(0, $now->timestamp - $lastSeenTs) : null;
            $active = $secondsAgo !== null && $secondsAgo <= self::ACTIVE_THRESHOLD_SECONDS;

            $perMinute = [];
            $peakRpm = 0;
            foreach ($minuteSlots as $slot) {
                $count = (int) ($values[$this->minuteKey($node, $slot)] ?? 0);
                if ($count > $peakRpm) {
                    $peakRpm = $count;
                }
                $perMinute[] = [
                    'label' => $slot->format('H:i'),
                    'count' => $count,
                ];
            }

            $currentRpm = $perMinute !== [] ? $perMinute[count($perMinute) - 1]['count'] : 0;
            $uptimeSeconds = ($active && $startedAtTs !== null)
                ? max(0, $now->timestamp - $startedAtTs)
                : null;

            $lastSeenCarbon = $lastSeenTs !== null ? Carbon::createFromTimestamp($lastSeenTs) : null;

            $result[] = [
                'name' => $node,
                'is_current' => $node === $currentNode,
                'active' => $active,
                'status_label' => $active ? 'Aktif' : 'Tidak aktif',
                'last_seen_timestamp' => $lastSeenTs,
                'last_seen_iso' => $lastSeenCarbon?->toIso8601String(),
                'last_seen_human' => $lastSeenCarbon?->diffForHumans() ?? 'Belum tercatat',
                'seconds_ago' => $secondsAgo,
                'total_requests' => (int) ($values[$this->totalKey($node)] ?? 0),
                'current_rpm' => $currentRpm,
                'peak_rpm' => $peakRpm,
                'uptime_seconds' => $uptimeSeconds,
                'uptime_human' => $uptimeSeconds !== null
                    ? $this->formatDuration($uptimeSeconds)
                    : 'Node sedang mati / tidak terjangkau',
                'per_minute' => $perMinute,
            ];
        }

        return $result;
    }

    private function registerKnownNode(string $node): void
    {
        $nodes = Cache::get(self::KNOWN_NODES_KEY, []);
        if (is_array($nodes) && in_array($node, $nodes, true)) {
            return;
        }

        try {
            Cache::lock('metrics:known_nodes_lock', 3)->get(function () use ($node): void {
                $current = Cache::get(self::KNOWN_NODES_KEY, []);
                if (! is_array($current)) {
                    $current = [];
                }
                if (! in_array($node, $current, true)) {
                    $current[] = $node;
                    sort($current);
                    Cache::forever(self::KNOWN_NODES_KEY, $current);
                }
            });
        } catch (Throwable) {
            $current = is_array($nodes) ? $nodes : [];
            if (! in_array($node, $current, true)) {
                $current[] = $node;
                sort($current);
                Cache::forever(self::KNOWN_NODES_KEY, $current);
            }
        }
    }

    private function incrementSharedCounter(string $key, CarbonInterface $expiresAt): void
    {
        Cache::add($key, 0, $expiresAt);
        if (Cache::increment($key) === false) {
            Cache::put($key, 1, $expiresAt);
        }
    }

    private function detectProcessStartedAt(string $node, int $fallbackTimestamp): int
    {
        if (PHP_OS_FAMILY === 'Linux' && @is_readable('/proc/1')) {
            $mtime = @filemtime('/proc/1');
            if ($mtime !== false && $mtime > 0) {
                return (int) $mtime;
            }
        }

        return (int) Cache::remember(
            "metrics:node:{$node}:boot_fallback",
            now()->addDays(7),
            static fn (): int => $fallbackTimestamp,
        );
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} detik";
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days} hari";
        }
        if ($hours > 0) {
            $parts[] = "{$hours} jam";
        }
        if ($minutes > 0) {
            $parts[] = "{$minutes} menit";
        }
        if ($days === 0 && $hours === 0) {
            $parts[] = "{$secs} detik";
        }

        return implode(' ', $parts);
    }

    private function heartbeatKey(string $node): string
    {
        return "metrics:node:{$node}:heartbeat";
    }

    private function totalKey(string $node): string
    {
        return "metrics:node:{$node}:total";
    }

    private function minuteKey(string $node, CarbonInterface $at): string
    {
        return sprintf('metrics:node:%s:min:%s', $node, $at->format('YmdHi'));
    }
}
