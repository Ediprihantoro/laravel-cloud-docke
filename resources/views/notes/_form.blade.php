@php
    $prefix = $prefix ?? 'page';
    $isModal = $prefix === 'modal';
    $note = $note ?? new \App\Models\Note();

    $initialTags = old('tags');
    if (! is_array($initialTags)) {
        if ($note->exists && $note->relationLoaded('tags')) {
            $initialTags = $note->tags->map(fn ($t) => [
                'name' => $t->name,
                'color' => $t->color,
            ])->values()->all();
        } else {
            $initialTags = [];
        }
    }

    $availableTags = ($allTags ?? collect())->map(fn ($t) => [
        'name' => $t->name,
        'color' => $t->color,
    ])->values()->all();

    $paletteKeys = array_keys(\App\Models\Tag::PALETTE);
    $paletteMeta = \App\Models\Tag::PALETTE;
@endphp

@csrf

<input type="hidden" name="tags_present" value="1">
@if ($isModal)
    <input type="hidden" name="modal_mode" value="{{ old('modal_mode', 'create') }}" data-modal-mode-input>
    <input type="hidden" name="modal_note_id" value="{{ old('modal_note_id', '') }}" data-modal-note-id-input>
@endif

<div style="display: flex; flex-direction: column; gap: 16px;">
    {{-- Judul --}}
    <div>
        <label class="field-label" for="{{ $prefix }}-title">
            <span>Judul catatan</span>
            <span class="field-hint" data-title-counter>{{ mb_strlen((string) old('title', $note->title ?? '')) }}/150</span>
        </label>
        <input id="{{ $prefix }}-title"
               name="title"
               type="text"
               class="input"
               maxlength="150"
               required
               placeholder="Misalnya: Rencana Rilis Layanan Docker"
               value="{{ old('title', $note->title ?? '') }}"
               data-note-title-input>
        @error('title')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    {{-- Tag berwarna (maks 5) --}}
    <div class="tag-editor"
         data-tag-editor
         data-max-tags="{{ \App\Models\Tag::MAX_PER_NOTE }}"
         data-initial-tags='@json($initialTags)'
         data-all-tags='@json($availableTags)'>
        <div class="field-label">
            <span>Tag berwarna</span>
            <span class="field-hint" data-tag-counter>0/{{ \App\Models\Tag::MAX_PER_NOTE }} tag</span>
        </div>

        <div class="tag-editor-pills" data-tag-pills></div>
        <div data-tag-inputs></div>

        <div class="tag-input-row">
            <div class="tag-input-wrap">
                <input type="text"
                       id="{{ $prefix }}-tag-entry"
                       name="tags_text"
                       class="input"
                       maxlength="40"
                       autocomplete="off"
                       placeholder="Ketik tag lalu Enter (maks. {{ \App\Models\Tag::MAX_PER_NOTE }})..."
                       aria-label="Tambah tag"
                       data-tag-entry>
                <div class="tag-suggestions" data-tag-suggestions hidden></div>
            </div>

            <div class="color-palette-picker" role="group" aria-label="Pilih warna tag baru" data-color-picker>
                @foreach ($paletteMeta as $colorKey => $colorInfo)
                    <button type="button"
                            class="color-swatch {{ $loop->first ? 'is-selected' : '' }}"
                            data-color-choice="{{ $colorKey }}"
                            style="background-color: {{ $colorInfo['hex'] }};"
                            title="{{ $colorInfo['label'] }}"
                            aria-label="Warna {{ $colorInfo['label'] }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"></button>
                @endforeach
            </div>

            <button type="button" class="btn btn-secondary btn-sm" data-tag-add-btn>
                + Tag
            </button>
        </div>

        <div class="field-error" data-tag-limit-error hidden></div>
        @error('tags')
            <div class="field-error">{{ $message }}</div>
        @enderror
        @error('tags.*.name')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    {{-- Pin toggle --}}
    <div>
        <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.9rem; font-weight: 500;">
            <input type="checkbox"
                   name="is_pinned"
                   value="1"
                   style="width: 16px; height: 16px; accent-color: var(--accent);"
                   data-note-pin-input
                   @checked((bool) old('is_pinned', $note->is_pinned ?? false))>
            <span>Sematkan catatan ini di bagian atas</span>
        </label>
    </div>

    {{-- Isi catatan: Tab Tulis & Pratinjau --}}
    <div data-markdown-editor data-preview-url="{{ route('notes.preview') }}">
        <label class="field-label" for="{{ $prefix }}-content">
            <span>Isi catatan (Markdown &amp; Checklist)</span>
            <span class="field-hint">Mendukung <code>- [ ]</code> daftar tugas &amp; tabel</span>
        </label>

        <div class="editor-tabs">
            <div class="tab-list" role="tablist" aria-label="Mode editor catatan">
                <button type="button"
                        class="tab-btn is-active"
                        role="tab"
                        aria-selected="true"
                        data-editor-tab="write">
                    Tulis
                </button>
                <button type="button"
                        class="tab-btn"
                        role="tab"
                        aria-selected="false"
                        data-editor-tab="preview">
                    Pratinjau
                </button>
            </div>

            <div class="md-toolbar" data-md-toolbar>
                <button type="button" class="md-tool-btn" data-md-insert="bold" title="Tebal">B</button>
                <button type="button" class="md-tool-btn" data-md-insert="italic" title="Miring"><em>I</em></button>
                <button type="button" class="md-tool-btn" data-md-insert="heading" title="Heading">H2</button>
                <button type="button" class="md-tool-btn" data-md-insert="checklist" title="Tambah item checklist">☐ Tugas</button>
                <button type="button" class="md-tool-btn" data-md-insert="code" title="Kode">&lt;/&gt;</button>
                <button type="button" class="md-tool-btn" data-md-insert="link" title="Tautan">Tautan</button>
            </div>
        </div>

        <div data-editor-write-panel>
            <textarea id="{{ $prefix }}-content"
                      name="content"
                      class="textarea"
                      rows="8"
                      maxlength="20000"
                      placeholder="Tulis catatan dengan Markdown atau checklist (- [ ] tugas)..."
                      data-note-content-input>{{ old('content', $note->content ?? '') }}</textarea>
        </div>

        <div class="md-preview-box markdown-body" data-editor-preview-panel hidden>
            <p style="color: var(--text-muted); margin: 0;">Memuat pratinjau...</p>
        </div>

        @error('content')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 22px; flex-wrap: wrap;">
    @if ($isModal)
        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
    @else
        <a class="btn btn-secondary" href="{{ route('notes.index') }}">Batal</a>
    @endif
    <button type="submit" class="btn btn-primary" data-note-submit-btn>
        {{ $submit ?? 'Simpan' }}
    </button>
</div>
