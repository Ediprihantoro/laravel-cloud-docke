<?php

namespace App\Http\Controllers;

use App\Services\NodeMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Dashboard status /info: menampilkan node yang melayani, riwayat semua node,
 * grafik request per menit, serta status koneksi database, cache, dan session.
 */
class InfoController extends Controller
{
    public function __construct(private readonly NodeMetricsService $metrics)
    {
    }

    public function __invoke(Request $request): View|JsonResponse
    {
        $payload = $this->buildPayload();

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json(
                $payload,
                200,
                [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            );
        }

        return view('info', ['dashboard' => $payload]);
    }

    public function status(): JsonResponse
    {
        return response()->json(
            $this->buildPayload(),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(): array
    {
        $currentNode = gethostname() ?: 'app';
        $connection = config('database.default');

        $dbStatus = $this->checkDatabase($connection);
        $cacheStatus = $this->checkCache();
        $sessionStatus = $this->checkSession();

        return [
            'current_node' => $currentNode,
            'container' => $currentNode,
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'locale' => app()->getLocale(),
            'timezone' => config('app.timezone'),
            'waktu_server' => now()->toIso8601String(),
            'waktu_server_human' => now()->translatedFormat('l, d F Y H:i:s'),
            'database' => $dbStatus,
            'cache' => $cacheStatus,
            'session' => $sessionStatus,
            'nodes' => $this->metrics->snapshot($currentNode),
        ];
    }

    /**
     * @return array{ok: bool, status: string, driver: mixed, host: mixed, nama: mixed, latency_ms: float|null}
     */
    private function checkDatabase(string $connection): array
    {
        $start = microtime(true);

        try {
            DB::connection($connection)->getPdo();
            DB::connection($connection)->select('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 1);

            return [
                'ok' => true,
                'status' => 'terhubung',
                'driver' => $connection,
                'host' => config("database.connections.{$connection}.host"),
                'nama' => config("database.connections.{$connection}.database"),
                'latency_ms' => $latency,
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status' => 'gagal terhubung',
                'driver' => $connection,
                'host' => config("database.connections.{$connection}.host"),
                'nama' => config("database.connections.{$connection}.database"),
                'latency_ms' => null,
            ];
        }
    }

    /**
     * @return array{ok: bool, status: string, driver: mixed}
     */
    private function checkCache(): array
    {
        $driver = config('cache.default');

        try {
            $probeKey = 'metrics:cache_health_probe';
            Cache::put($probeKey, 'ok', 60);
            $ok = Cache::get($probeKey) === 'ok';

            return [
                'ok' => $ok,
                'status' => $ok ? 'terhubung' : 'gagal membaca',
                'driver' => $driver,
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status' => 'gagal terhubung',
                'driver' => $driver,
            ];
        }
    }

    /**
     * @return array{ok: bool, status: string, driver: mixed, table: mixed}
     */
    private function checkSession(): array
    {
        $driver = config('session.driver');
        $table = config('session.table', 'sessions');

        try {
            if ($driver === 'database') {
                DB::connection(config('session.connection'))->table($table)->limit(1)->count();
            }

            return [
                'ok' => $driver !== 'file',
                'status' => $driver === 'file' ? 'file (tidak disarankan)' : 'terhubung',
                'driver' => $driver,
                'table' => $driver === 'database' ? $table : null,
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status' => 'gagal terhubung',
                'driver' => $driver,
                'table' => $table,
            ];
        }
    }
}
