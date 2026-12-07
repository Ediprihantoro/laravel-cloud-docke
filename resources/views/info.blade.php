@extends('layouts.app')

@section('title', 'Dashboard Status')

@section('content')
    <div id="status-dashboard" data-status-url="{{ route('info.status') }}">
        <div class="page-head">
            <div class="page-title-group">
                <h1 class="page-title">Dashboard Status Cluster</h1>
                <span class="status-pill is-ok" id="dash-live-pill">
                    <span class="node-dot" aria-hidden="true"></span>
                    <span>Auto-refresh 5 detik</span>
                </span>
            </div>

            <div class="page-actions">
                <span id="dash-last-sync" style="font-size: 0.82rem; color: var(--text-muted);">
                    Diperbarui {{ $dashboard['waktu_server_human'] }}
                </span>
                <button type="button" id="dash-toggle-auto" class="btn btn-secondary btn-sm" aria-pressed="true">
                    Jeda otomatis
                </button>
                <button type="button" id="dash-refresh-now" class="btn btn-primary btn-sm">
                    Segarkan
                </button>
            </div>
        </div>

        {{-- Ringkasan Koneksi & Runtime --}}
        <section class="stats-grid" aria-label="Ringkasan layanan">
            <div class="panel-card">
                <div class="stat-label">Node yang Melayani</div>
                <div class="stat-value" id="dash-current-node" style="font-family: var(--font-mono);">
                    {{ $dashboard['current_node'] }}
                </div>
                <div class="stat-meta">Round-robin via load balancer</div>
            </div>

            <div class="panel-card">
                <div class="stat-label">Database</div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span id="dash-db-badge"
                          class="status-pill {{ $dashboard['database']['ok'] ? 'is-ok' : 'is-down' }}">
                        {{ ucfirst($dashboard['database']['status']) }}
                    </span>
                    <span id="dash-db-latency" style="font-size: 0.85rem; color: var(--text-secondary);">
                        @if ($dashboard['database']['latency_ms'] !== null)
                            {{ $dashboard['database']['latency_ms'] }} ms
                        @endif
                    </span>
                </div>
                <div class="stat-meta" id="dash-db-meta">
                    {{ $dashboard['database']['driver'] }} · {{ $dashboard['database']['host'] ?: 'lokal' }} / {{ $dashboard['database']['nama'] }}
                </div>
            </div>

            <div class="panel-card">
                <div class="stat-label">Cache &amp; Session Store</div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span id="dash-cache-badge"
                          class="status-pill {{ ($dashboard['cache']['ok'] && $dashboard['session']['ok']) ? 'is-ok' : 'is-down' }}">
                        {{ ($dashboard['cache']['ok'] && $dashboard['session']['ok']) ? 'Terhubung' : 'Bermasalah' }}
                    </span>
                </div>
                <div class="stat-meta" id="dash-cache-meta">
                    Cache: {{ $dashboard['cache']['driver'] }} ({{ $dashboard['cache']['status'] }}) ·
                    Session: {{ $dashboard['session']['driver'] }} ({{ $dashboard['session']['status'] }})
                </div>
            </div>

            <div class="panel-card">
                <div class="stat-label">Lingkungan Aplikasi</div>
                <div class="stat-value" style="font-size: 1.12rem;">
                    Laravel {{ $dashboard['laravel'] }}
                </div>
                <div class="stat-meta">
                    PHP {{ $dashboard['php'] }} · Locale {{ $dashboard['locale'] }} · {{ $dashboard['timezone'] }}
                </div>
            </div>
        </section>

        {{-- Daftar Node & Grafik Mini 60 Menit --}}
        <section aria-label="Status node aplikasi">
            <div class="section-label" style="margin-top: 0;">
                <span>Semua Node yang Pernah Terlihat (Aktif bila terlihat ≤ 30 detik)</span>
            </div>

            <div id="dash-nodes-grid" class="nodes-grid">
                @foreach ($dashboard['nodes'] as $node)
                    @php
                        $peak = max(1, (int) $node['peak_rpm']);
                    @endphp
                    <article class="panel-card"
                             style="{{ ! $node['active'] ? 'border-color: var(--danger-border); opacity: 0.88;' : ($node['is_current'] ? 'border-color: var(--accent-border);' : '') }}">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <h2 style="margin: 0; font-size: 1.15rem; font-family: var(--font-mono);">
                                    {{ $node['name'] }}
                                </h2>
                                @if ($node['is_current'])
                                    <span class="count-pill">Melayani request ini</span>
                                @endif
                            </div>

                            <span class="status-pill {{ $node['active'] ? 'is-ok' : 'is-down' }}">
                                {{ $node['active'] ? 'Aktif' : 'Mati / Tidak aktif' }}
                            </span>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 14px; font-size: 0.86rem;">
                            <div>
                                <div style="color: var(--text-muted); font-size: 0.78rem;">Total Request</div>
                                <div style="font-weight: 700; font-size: 1.05rem;">{{ number_format($node['total_requests'], 0, ',', '.') }}</div>
                            </div>
                            <div>
                                <div style="color: var(--text-muted); font-size: 0.78rem;">Request Menit Ini</div>
                                <div style="font-weight: 700; font-size: 1.05rem;">{{ $node['current_rpm'] }} req/mnt</div>
                            </div>
                            <div>
                                <div style="color: var(--text-muted); font-size: 0.78rem;">Terlihat Terakhir</div>
                                <div style="font-weight: 600;">{{ $node['last_seen_human'] }}</div>
                            </div>
                            <div>
                                <div style="color: var(--text-muted); font-size: 0.78rem;">Uptime Proses</div>
                                <div style="font-weight: 600;">{{ $node['uptime_human'] }}</div>
                            </div>
                        </div>

                        <div class="sparkline-wrap">
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 6px;">
                                <span>Trafik 60 menit terakhir</span>
                                <span>Puncak: {{ $node['peak_rpm'] }} req/mnt</span>
                            </div>
                            <svg class="sparkline-svg" viewBox="0 0 360 64" preserveAspectRatio="none" role="img" aria-label="Grafik request 60 menit terakhir untuk {{ $node['name'] }}">
                                @foreach ($node['per_minute'] as $idx => $point)
                                    @php
                                        $barHeight = $point['count'] > 0 ? max(4, (int) round(($point['count'] / $peak) * 56)) : 2;
                                        $x = $idx * 6;
                                        $y = 62 - $barHeight;
                                        $fill = $node['active'] ? 'var(--accent)' : 'var(--danger)';
                                        $opacity = $point['count'] > 0 ? '0.9' : '0.22';
                                    @endphp
                                    <rect x="{{ $x }}"
                                          y="{{ $y }}"
                                          width="4"
                                          height="{{ $barHeight }}"
                                          rx="1.5"
                                          fill="{{ $fill }}"
                                          opacity="{{ $opacity }}">
                                        <title>{{ $point['label'] }}: {{ $point['count'] }} request</title>
                                    </rect>
                                @endforeach
                            </svg>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection
