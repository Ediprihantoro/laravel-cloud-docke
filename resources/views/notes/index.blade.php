@extends('layouts.app')

@section('title', 'Daftar Catatan')

@php
    $view = $filters['view'];
    $q = $filters['q'];
    $tagFilter = $filters['tag'];
    $sort = $filters['sort'];

    $exportParams = array_filter([
        'view' => $view !== 'semua' ? $view : null,
        'q' => $q !== '' ? $q : null,
        'tag' => $tagFilter !== '' ? $tagFilter : null,
        'sort' => $sort !== 'updated_desc' ? $sort : null,
    ]);

    $pinnedNotes = $view === 'semua' ? $notes->getCollection()->where('is_pinned', true) : collect();
    $otherNotes = $view === 'semua' ? $notes->getCollection()->where('is_pinned', false) : $notes->getCollection();

    $modalReopen = $errors->any() && old('modal_mode') !== null;
    $modalMode = old('modal_mode', 'create');
    $modalNoteId = old('modal_note_id');
    $modalFormAction = ($modalMode === 'edit' && $modalNoteId)
        ? route('notes.update', $modalNoteId)
        : route('notes.store');
@endphp

@section('content')
    <div class="page-head">
        <div class="page-title-group">
            <h1 class="page-title">Daftar Catatan</h1>
            <span class="count-pill" id="notes-count-pill">{{ $notes->total() }} catatan</span>
        </div>

        <div class="page-actions">
            @if ($view === 'sampah' && $counts['sampah'] > 0)
                <form method="POST"
                      action="{{ route('notes.trash.empty') }}"
                      data-confirm-title="Kosongkan tempat sampah?"
                      data-confirm-message="Seluruh {{ $counts['sampah'] }} catatan di tempat sampah akan dihapus permanen dan tidak bisa dikembalikan."
                      data-confirm-button="Kosongkan sampah">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline btn-sm">
                        Kosongkan sampah
                    </button>
                </form>
            @endif

            <div class="dropdown">
                <button type="button"
                        class="btn btn-secondary btn-sm"
                        data-dropdown-toggle
                        aria-expanded="false">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Ekspor</span>
                </button>
                <div class="dropdown-menu" id="export-menu-links" hidden>
                    <a class="dropdown-item" href="{{ route('export', array_merge($exportParams, ['format' => 'md'])) }}">
                        Ekspor Markdown (.md)
                    </a>
                    <a class="dropdown-item" href="{{ route('export', array_merge($exportParams, ['format' => 'json'])) }}">
                        Ekspor JSON (.json)
                    </a>
                </div>
            </div>

            <a class="btn btn-primary desktop-create-btn"
               href="{{ route('notes.create') }}"
               data-open-create-note
               title="Buat catatan baru (N)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>+ Catatan baru</span>
            </a>
        </div>
    </div>

    {{-- Toolbar: View Switcher, Search, Tag Filter, Sort --}}
    <section class="toolbar-panel" aria-label="Filter dan pencarian catatan">
        <div class="toolbar-top">
            <nav class="segmented" aria-label="Tampilan catatan">
                <a class="segmented-item {{ $view === 'semua' ? 'is-active' : '' }}"
                   href="{{ route('notes.index', array_filter(['q' => $q ?: null, 'tag' => $tagFilter ?: null, 'sort' => $sort !== 'updated_desc' ? $sort : null])) }}">
                    <span>Semua</span>
                    <span class="segmented-badge">{{ $counts['semua'] }}</span>
                </a>
                <a class="segmented-item {{ $view === 'arsip' ? 'is-active' : '' }}"
                   href="{{ route('notes.index', array_filter(['view' => 'arsip', 'q' => $q ?: null, 'tag' => $tagFilter ?: null, 'sort' => $sort !== 'updated_desc' ? $sort : null])) }}">
                    <span>Arsip</span>
                    <span class="segmented-badge">{{ $counts['arsip'] }}</span>
                </a>
                <a class="segmented-item {{ $view === 'sampah' ? 'is-active' : '' }}"
                   href="{{ route('notes.index', array_filter(['view' => 'sampah', 'q' => $q ?: null, 'tag' => $tagFilter ?: null, 'sort' => $sort !== 'updated_desc' ? $sort : null])) }}">
                    <span>Sampah</span>
                    <span class="segmented-badge">{{ $counts['sampah'] }}</span>
                </a>
            </nav>

            @if ($q !== '' || $tagFilter !== '')
                <div class="active-filters">
                    <span>Filter aktif:</span>
                    @if ($q !== '')
                        <span class="tag-chip" data-tag-color="indigo">Kata: "{{ $q }}"</span>
                    @endif
                    @if ($tagFilter !== '')
                        <span class="tag-chip" data-tag-color="purple">Tag: {{ $tagFilter }}</span>
                    @endif
                    <a class="link-btn" style="font-size: 0.82rem; color: var(--accent);"
                       href="{{ route('notes.index', $view !== 'semua' ? ['view' => $view] : []) }}">
                        Reset
                    </a>
                </div>
            @endif
        </div>

        <form id="notes-filter-form" class="toolbar-controls" method="GET" action="{{ route('notes.index') }}">
            @if ($view !== 'semua')
                <input type="hidden" name="view" value="{{ $view }}">
            @endif

            <div class="search-box">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <input id="search-input"
                       class="input search-input"
                       type="search"
                       name="q"
                       value="{{ $q }}"
                       placeholder="Cari judul atau isi... (/)"
                       aria-label="Cari catatan"
                       autocomplete="off">
                @if ($q !== '')
                    <a class="search-clear"
                       href="{{ route('notes.index', array_filter(['view' => $view !== 'semua' ? $view : null, 'tag' => $tagFilter ?: null, 'sort' => $sort !== 'updated_desc' ? $sort : null])) }}"
                       aria-label="Hapus pencarian">
                        ×
                    </a>
                @endif
            </div>

            <select id="tag-filter" class="select" name="tag" aria-label="Filter menurut tag">
                <option value="">Semua tag</option>
                @foreach ($allTags as $tagOption)
                    <option value="{{ $tagOption->name }}" @selected($tagFilter === $tagOption->name)>
                        {{ $tagOption->name }}
                    </option>
                @endforeach
            </select>

            <select id="sort-filter" class="select" name="sort" aria-label="Urutkan catatan">
                <option value="updated_desc" @selected($sort === 'updated_desc')>Terbaru diperbarui</option>
                <option value="updated_asc" @selected($sort === 'updated_asc')>Terlama diperbarui</option>
                <option value="title_asc" @selected($sort === 'title_asc')>Judul A–Z</option>
            </select>
        </form>
    </section>

    {{-- Skeleton saat memuat hasil pencarian/filter --}}
    <div id="notes-skeleton" class="skeleton-grid" hidden aria-hidden="true">
        @for ($i = 0; $i < 4; $i++)
            <div class="skeleton-card">
                <div class="skeleton-line title"></div>
                <div class="skeleton-line"></div>
                <div class="skeleton-line short"></div>
            </div>
        @endfor
    </div>

    {{-- Workspace Daftar Catatan --}}
    <div id="notes-workspace" data-view="{{ $view }}">
        @if ($notes->isEmpty())
            @include('notes._empty', ['filters' => $filters])
        @else
            @if ($view === 'semua')
                <section id="pinned-section" @if ($pinnedNotes->isEmpty()) hidden @endif>
                    <div class="section-label">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>
                        </svg>
                        <span>Disematkan</span>
                    </div>
                    <div id="pinned-grid" class="notes-grid">
                        @foreach ($pinnedNotes as $note)
                            @include('notes._card', ['note' => $note, 'cardMeta' => $cardMeta, 'filters' => $filters])
                        @endforeach
                    </div>
                </section>

                <section id="other-section" @if ($otherNotes->isEmpty()) hidden @endif>
                    <div class="section-label" id="other-section-label" @if ($pinnedNotes->isEmpty()) hidden @endif>
                        <span>Lainnya</span>
                    </div>
                    <div id="other-grid" class="notes-grid">
                        @foreach ($otherNotes as $note)
                            @include('notes._card', ['note' => $note, 'cardMeta' => $cardMeta, 'filters' => $filters])
                        @endforeach
                    </div>
                </section>
            @else
                <div class="notes-grid">
                    @foreach ($notes as $note)
                        @include('notes._card', ['note' => $note, 'cardMeta' => $cardMeta, 'filters' => $filters])
                    @endforeach
                </div>
            @endif

            @if ($notes->hasPages())
                <nav class="pager" aria-label="Paginasi catatan">
                    @if ($notes->onFirstPage())
                        <span style="opacity: 0.5;">« Sebelumnya</span>
                    @else
                        <a class="btn btn-secondary btn-sm" href="{{ $notes->previousPageUrl() }}">« Sebelumnya</a>
                    @endif

                    <span>Halaman <strong>{{ $notes->currentPage() }}</strong> dari {{ $notes->lastPage() }}</span>

                    @if ($notes->hasMorePages())
                        <a class="btn btn-secondary btn-sm" href="{{ $notes->nextPageUrl() }}">Berikutnya »</a>
                    @else
                        <span style="opacity: 0.5;">Berikutnya »</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>

    {{-- Mobile Floating Action Button --}}
    <a class="fab-create"
       href="{{ route('notes.create') }}"
       data-open-create-note
       aria-label="Buat catatan baru">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        <span>Catatan baru</span>
    </a>

    {{-- Modal Editor Catatan (Buat / Ubah) --}}
    <div id="note-editor-modal"
         class="modal-backdrop"
         role="dialog"
         aria-modal="true"
         aria-labelledby="note-editor-modal-title"
         data-auto-open="{{ $modalReopen ? '1' : '0' }}"
         data-store-url="{{ route('notes.store') }}"
         data-update-url-template="{{ route('notes.update', '__ID__') }}"
         hidden>
        <div class="modal-panel modal-panel--lg">
            <div class="modal-header">
                <h2 id="note-editor-modal-title" class="modal-title">
                    {{ $modalMode === 'edit' ? 'Ubah Catatan' : 'Catatan Baru' }}
                </h2>
                <button type="button" class="icon-btn sm" data-modal-close aria-label="Tutup editor catatan">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <form id="note-editor-form"
                      method="POST"
                      action="{{ $modalFormAction }}"
                      data-note-form>
                    <input type="hidden" name="_method" value="{{ $modalMode === 'edit' ? 'PUT' : 'POST' }}" data-method-spoof>
                    @include('notes._form', [
                        'prefix' => 'modal',
                        'note' => new \App\Models\Note(),
                        'allTags' => $allTags,
                        'submit' => $modalMode === 'edit' ? 'Perbarui' : 'Simpan',
                    ])
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Detail Catatan (Markdown + Checklist Interaktif) --}}
    <div id="note-detail-modal"
         class="modal-backdrop"
         role="dialog"
         aria-modal="true"
         aria-labelledby="note-detail-title"
         hidden>
        <div class="modal-panel modal-panel--lg">
            <div class="modal-header">
                <div style="min-width: 0;">
                    <h2 id="note-detail-title" class="modal-title" style="overflow-wrap: anywhere;">Detail Catatan</h2>
                    <div id="note-detail-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;"></div>
                </div>
                <button type="button" class="icon-btn sm" data-modal-close aria-label="Tutup detail catatan">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 16px;">
                <div id="note-detail-tags" class="tag-list"></div>
                <div id="note-detail-body" class="markdown-body"></div>
            </div>
            <div class="modal-footer" style="justify-content: space-between; flex-wrap: wrap;">
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a id="note-detail-export-md" class="btn btn-secondary btn-sm" href="#">Ekspor .md</a>
                    <a id="note-detail-export-json" class="btn btn-secondary btn-sm" href="#">Ekspor .json</a>
                    <a id="note-detail-full-link" class="btn btn-ghost btn-sm" href="#">Buka halaman penuh</a>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" id="note-detail-edit-btn" class="btn btn-primary btn-sm">Ubah catatan</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-modal-close>Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection
