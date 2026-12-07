<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark light">
    <title>@yield('title', 'Catatan') · {{ config('app.name', 'Catatan Cloud') }}</title>

    {{-- Terapkan tema sebelum render pertama agar tidak berkedip --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('catatan-theme');
                var theme = (saved === 'light' || saved === 'dark')
                    ? saved
                    : (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
                document.documentElement.dataset.theme = theme;
            } catch (e) {
                document.documentElement.dataset.theme = 'dark';
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body data-create-url="{{ route('notes.create') }}">
    <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

    <header class="topbar">
        <div class="wrap topbar-inner">
            <div class="topbar-left">
                <a class="brand" href="{{ route('notes.index') }}">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>
                        </svg>
                    </span>
                    <span>{{ config('app.name', 'Catatan Cloud') }}</span>
                </a>

                <nav class="top-nav" aria-label="Navigasi utama">
                    <a class="top-nav-link {{ request()->routeIs('notes.*') ? 'is-active' : '' }}"
                       href="{{ route('notes.index') }}">
                        Catatan
                    </a>
                    <a class="top-nav-link {{ request()->routeIs('info*') ? 'is-active' : '' }}"
                       href="{{ route('info') }}">
                        Status Node
                    </a>
                </nav>
            </div>

            <div class="topbar-right">
                <span class="node-badge" id="header-node-badge" title="Nama container yang melayani request ini">
                    <span class="node-dot" aria-hidden="true"></span>
                    <span>Dilayani oleh <strong id="header-node-name">{{ gethostname() ?: 'app' }}</strong></span>
                </span>

                <button type="button"
                        class="icon-btn"
                        data-open-shortcuts
                        aria-label="Bantuan pintasan keyboard"
                        title="Pintasan keyboard (?)">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </button>

                <button type="button"
                        id="theme-toggle"
                        class="icon-btn"
                        aria-label="Ubah tema gelap atau terang"
                        aria-pressed="true"
                        title="Ubah tema">
                    <svg class="theme-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2"/><path d="M12 20v2"/>
                        <path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/>
                        <path d="M2 12h2"/><path d="M20 12h2"/>
                        <path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
                    </svg>
                    <svg class="theme-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true">
        @if (session('status'))
            <div data-flash-toast data-type="success" data-message="{{ session('status') }}" hidden></div>
        @endif
        @if (session('error'))
            <div data-flash-toast data-type="error" data-message="{{ session('error') }}" hidden></div>
        @endif
    </div>

    <main id="main-content" class="app-main">
        <div class="wrap">
            @yield('content')
        </div>
    </main>

    <footer class="app-footer">
        <div class="wrap footer-inner">
            <div class="footer-links">
                <span>Laravel {{ app()->version() }}</span>
                <span aria-hidden="true">·</span>
                <span>PHP {{ PHP_VERSION }}</span>
                <span aria-hidden="true">·</span>
                <a href="{{ route('info') }}">/info</a>
            </div>
            <div class="footer-links">
                <button type="button" class="link-btn" data-open-shortcuts>Pintasan keyboard (?)</button>
            </div>
        </div>
    </footer>

    {{-- Modal Konfirmasi Global (Pengganti window.confirm) --}}
    <div id="confirm-modal"
         class="modal-backdrop"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title"
         aria-describedby="confirm-modal-message"
         hidden>
        <div class="modal-panel modal-panel--sm">
            <div class="modal-header">
                <h2 id="confirm-modal-title" class="modal-title">Konfirmasi tindakan</h2>
                <button type="button" class="icon-btn sm" data-modal-close aria-label="Tutup dialog">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <p id="confirm-modal-message" style="margin: 0; color: var(--text-secondary);">
                    Apakah Anda yakin ingin melanjutkan tindakan ini?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="button" id="confirm-modal-submit" class="btn btn-danger">Ya, lanjutkan</button>
            </div>
        </div>
    </div>

    {{-- Modal Bantuan Pintasan Keyboard --}}
    <div id="shortcuts-modal"
         class="modal-backdrop"
         role="dialog"
         aria-modal="true"
         aria-labelledby="shortcuts-modal-title"
         hidden>
        <div class="modal-panel modal-panel--sm">
            <div class="modal-header">
                <h2 id="shortcuts-modal-title" class="modal-title">Pintasan Keyboard</h2>
                <button type="button" class="icon-btn sm" data-modal-close aria-label="Tutup bantuan pintasan">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <span style="color: var(--text-secondary);">Buat catatan baru</span>
                        <kbd>N</kbd>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <span style="color: var(--text-secondary);">Fokus ke kolom pencarian</span>
                        <kbd>/</kbd>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <span style="color: var(--text-secondary);">Simpan catatan di editor</span>
                        <span><kbd>Ctrl</kbd> + <kbd>Enter</kbd></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <span style="color: var(--text-secondary);">Tutup modal atau dialog</span>
                        <kbd>Esc</kbd>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <span style="color: var(--text-secondary);">Buka/tutup bantuan ini</span>
                        <kbd>?</kbd>
                    </div>
                </div>
                <p style="margin: 16px 0 0; font-size: 0.8rem; color: var(--text-muted);">
                    Pintasan tombol tunggal dinonaktifkan otomatis saat mengetik di kolom input atau editor.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-modal-close>Mengerti</button>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
