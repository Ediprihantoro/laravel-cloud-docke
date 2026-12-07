@php
    $view = $filters['view'] ?? 'semua';
    $hasSearchOrTag = ($filters['q'] ?? '') !== '' || ($filters['tag'] ?? '') !== '';
@endphp

<div class="empty-state">
    @if ($hasSearchOrTag)
        <svg class="empty-state-svg" viewBox="0 0 96 96" fill="none" aria-hidden="true">
            <circle cx="42" cy="42" r="24" stroke="currentColor" stroke-width="3" opacity="0.35"/>
            <circle cx="42" cy="42" r="14" stroke="currentColor" stroke-width="2.5" stroke-dasharray="4 4"/>
            <path d="M60 60L78 78" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
            <path d="M36 36L48 48M48 36L36 48" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
        </svg>
        <h2>Tidak ada catatan yang cocok</h2>
        <p>Pencarian atau filter tag yang Anda pilih belum menemukan catatan yang sesuai.</p>
        <a class="btn btn-secondary" href="{{ route('notes.index', $view !== 'semua' ? ['view' => $view] : []) }}">
            Reset filter
        </a>
    @elseif ($view === 'arsip')
        <svg class="empty-state-svg" viewBox="0 0 96 96" fill="none" aria-hidden="true">
            <rect x="16" y="22" width="64" height="14" rx="4" stroke="currentColor" stroke-width="3" opacity="0.45"/>
            <path d="M22 36v34a6 6 0 0 0 6 6h40a6 6 0 0 0 6-6V36" stroke="currentColor" stroke-width="3"/>
            <path d="M40 52h16" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <h2>Arsip masih kosong</h2>
        <p>Catatan yang Anda arsipkan akan tersimpan rapi di sini tanpa memenuhi daftar utama.</p>
        <a class="btn btn-secondary" href="{{ route('notes.index') }}">Kembali ke semua catatan</a>
    @elseif ($view === 'sampah')
        <svg class="empty-state-svg" viewBox="0 0 96 96" fill="none" aria-hidden="true">
            <path d="M20 30h56" stroke="currentColor" stroke-width="3" stroke-linecap="round" opacity="0.5"/>
            <path d="M36 30v-6a4 4 0 0 1 4-4h16a4 4 0 0 1 4 4v6" stroke="currentColor" stroke-width="3"/>
            <path d="M26 30l4 44a6 6 0 0 0 6 5h24a6 6 0 0 0 6-5l4-44" stroke="currentColor" stroke-width="3"/>
            <path d="M41 44v20M55 44v20" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.5"/>
        </svg>
        <h2>Tempat sampah kosong</h2>
        <p>Catatan yang dihapus akan disimpan di sini dan dapat dipulihkan sebelum 30 hari.</p>
        <a class="btn btn-secondary" href="{{ route('notes.index') }}">Lihat semua catatan</a>
    @else
        <svg class="empty-state-svg" viewBox="0 0 96 96" fill="none" aria-hidden="true">
            <rect x="20" y="16" width="56" height="64" rx="10" stroke="currentColor" stroke-width="3" opacity="0.4"/>
            <path d="M34 36h28M34 48h28M34 60h18" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            <circle cx="68" cy="68" r="14" fill="var(--accent-soft)" stroke="currentColor" stroke-width="2.5"/>
            <path d="M68 62v12M62 68h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
        </svg>
        <h2>Belum ada catatan</h2>
        <p>Buat catatan pertama Anda lengkap dengan tag berwarna, format Markdown, dan daftar tugas.</p>
        <a class="btn btn-primary" href="{{ route('notes.create') }}" data-open-create-note>
            + Buat catatan pertama
        </a>
    @endif
</div>
