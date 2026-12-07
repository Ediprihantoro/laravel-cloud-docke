@php
    $meta = $cardMeta[$note->id] ?? [
        'excerpt' => '',
        'checklists' => ['items' => [], 'total' => 0, 'completed' => 0],
        'rendered_html' => '',
    ];
    $checklists = $meta['checklists'];
    $totalTasks = $checklists['total'];
    $doneTasks = $checklists['completed'];
    $percentTasks = $totalTasks > 0 ? (int) round(($doneTasks / $totalTasks) * 100) : 0;
    $isTrash = ($filters['view'] ?? 'semua') === 'sampah';
    $fullDate = $note->updated_at->translatedFormat('l, d F Y \\p\\u\\k\\u\\l H.i');

    $notePayload = [
        'id' => $note->id,
        'title' => $note->title,
        'content' => $note->content ?? '',
        'is_pinned' => (bool) $note->is_pinned,
        'is_archived' => $note->isArchived(),
        'tags' => $note->tags->map(fn ($t) => ['name' => $t->name, 'color' => $t->color])->values()->all(),
        'rendered_html' => $meta['rendered_html'],
        'checklists' => $checklists,
        'updated_human' => $note->updated_at->diffForHumans(),
        'updated_full' => $fullDate,
        'update_url' => route('notes.update', $note),
        'edit_url' => route('notes.edit', $note),
        'show_url' => route('notes.show', $note),
        'export_md_url' => route('notes.export', ['note' => $note, 'format' => 'md']),
        'export_json_url' => route('notes.export', ['note' => $note, 'format' => 'json']),
    ];
@endphp

<article class="note-card {{ $note->is_pinned && ! $isTrash ? 'is-pinned' : '' }}"
         data-note-card
         data-note-id="{{ $note->id }}"
         data-pinned="{{ $note->is_pinned ? '1' : '0' }}">
    <script type="application/json" data-note-json="{{ $note->id }}">@json($notePayload)</script>

    <div style="display: flex; flex-direction: column; gap: 10px;">
        <div class="note-card-top">
            <div class="note-card-title-wrap">
                <span class="pin-indicator"
                      data-card-pin-badge
                      @if (! ($note->is_pinned && ! $isTrash)) hidden @endif
                      title="Disematkan">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>
                    </svg>
                </span>
                <h2 class="note-card-title">
                    @if ($isTrash)
                        <span>{{ $note->title }}</span>
                    @else
                        <a href="{{ route('notes.show', $note) }}" data-open-detail-note="{{ $note->id }}">
                            {{ $note->title }}
                        </a>
                    @endif
                </h2>
            </div>
        </div>

        @if ($meta['excerpt'] !== '')
            <p class="note-card-excerpt">{{ $meta['excerpt'] }}</p>
        @endif

        @if ($totalTasks > 0)
            <div class="card-checklist" data-card-checklist="{{ $note->id }}">
                <div class="checklist-progress-row">
                    <span data-checklist-label>{{ $doneTasks }}/{{ $totalTasks }} selesai</span>
                    <div class="checklist-bar" aria-hidden="true">
                        <div class="checklist-bar-fill" data-checklist-bar style="width: {{ $percentTasks }}%;"></div>
                    </div>
                </div>
                <ul class="checklist-items">
                    @foreach (array_slice($checklists['items'], 0, 4) as $item)
                        <li class="checklist-item {{ $item['checked'] ? 'is-checked' : '' }}"
                            data-checklist-item-row="{{ $item['index'] }}">
                            <label>
                                <input type="checkbox"
                                       @checked($item['checked'])
                                       @disabled($isTrash)
                                       data-checklist-toggle
                                       data-note-id="{{ $note->id }}"
                                       data-checklist-index="{{ $item['index'] }}"
                                       aria-label="Ubah status: {{ $item['text'] }}">
                                <span>{{ $item['text'] }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
                @if ($totalTasks > 4 && ! $isTrash)
                    <button type="button"
                            class="link-btn"
                            style="font-size: 0.76rem; text-align: left; color: var(--accent);"
                            data-open-detail-note="{{ $note->id }}">
                        Lihat semua {{ $totalTasks }} tugas →
                    </button>
                @endif
            </div>
        @endif

        @if ($note->tags->isNotEmpty())
            <div class="tag-list">
                @foreach ($note->tags as $tag)
                    <a class="tag-chip"
                       data-tag-color="{{ $tag->color }}"
                       href="{{ route('notes.index', array_filter([
                           'view' => ($filters['view'] ?? 'semua') !== 'semua' ? $filters['view'] : null,
                           'q' => ($filters['q'] ?? '') !== '' ? $filters['q'] : null,
                           'sort' => ($filters['sort'] ?? 'updated_desc') !== 'updated_desc' ? $filters['sort'] : null,
                           'tag' => $tag->name,
                       ])) }}"
                       title="Filter berdasarkan tag {{ $tag->name }}">
                        <span class="tag-dot" aria-hidden="true"></span>
                        <span>{{ $tag->name }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="note-card-footer">
        <time class="note-time"
              datetime="{{ $note->updated_at->toIso8601String() }}"
              title="{{ $fullDate }}">
            @if ($isTrash && $note->deleted_at)
                Dihapus {{ $note->deleted_at->diffForHumans() }}
            @else
                Diperbarui {{ $note->updated_at->diffForHumans() }}
            @endif
        </time>

        <div class="card-actions">
            @if ($isTrash)
                <form method="POST" action="{{ route('notes.restore', $note->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="icon-btn sm"
                            aria-label="Pulihkan catatan {{ $note->title }}"
                            title="Pulihkan">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>
                        </svg>
                    </button>
                </form>

                <form method="POST"
                      action="{{ route('notes.force-destroy', $note->id) }}"
                      data-confirm-title="Hapus catatan permanen?"
                      data-confirm-message="Catatan &quot;{{ $note->title }}&quot; akan dihapus selamanya dan tidak dapat dipulihkan."
                      data-confirm-button="Hapus permanen">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="icon-btn sm danger"
                            aria-label="Hapus permanen {{ $note->title }}"
                            title="Hapus permanen">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </form>
            @else
                <form method="POST"
                      action="{{ route('notes.pin', $note) }}"
                      data-pin-form
                      data-note-id="{{ $note->id }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="icon-btn sm {{ $note->is_pinned ? 'is-active' : '' }}"
                            aria-label="{{ $note->is_pinned ? 'Lepas sematan' : 'Sematkan' }} catatan {{ $note->title }}"
                            aria-pressed="{{ $note->is_pinned ? 'true' : 'false' }}"
                            title="{{ $note->is_pinned ? 'Lepas sematan' : 'Sematkan' }}"
                            data-pin-btn>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="{{ $note->is_pinned ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>
                        </svg>
                    </button>
                </form>

                <a class="icon-btn sm"
                   href="{{ route('notes.edit', $note) }}"
                   data-open-edit-note="{{ $note->id }}"
                   aria-label="Ubah catatan {{ $note->title }}"
                   title="Ubah">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                </a>

                @if ($note->isArchived())
                    <form method="POST" action="{{ route('notes.unarchive', $note) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="icon-btn sm"
                                aria-label="Keluarkan dari arsip {{ $note->title }}"
                                title="Keluarkan dari arsip">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M12 17v-6"/><path d="m9 14 3-3 3 3"/>
                            </svg>
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('notes.archive', $note) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="icon-btn sm"
                                aria-label="Arsipkan catatan {{ $note->title }}"
                                title="Arsipkan">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>
                            </svg>
                        </button>
                    </form>
                @endif

                <div class="dropdown">
                    <button type="button"
                            class="icon-btn sm"
                            data-dropdown-toggle
                            aria-expanded="false"
                            aria-label="Menu ekspor catatan {{ $note->title }}"
                            title="Ekspor catatan">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                    </button>
                    <div class="dropdown-menu" hidden>
                        <a class="dropdown-item" href="{{ route('notes.export', ['note' => $note, 'format' => 'md']) }}">
                            Unduh Markdown (.md)
                        </a>
                        <a class="dropdown-item" href="{{ route('notes.export', ['note' => $note, 'format' => 'json']) }}">
                            Unduh JSON (.json)
                        </a>
                    </div>
                </div>

                <form method="POST"
                      action="{{ route('notes.destroy', $note) }}"
                      data-confirm-title="Pindahkan ke sampah?"
                      data-confirm-message="Catatan &quot;{{ $note->title }}&quot; akan dipindahkan ke Sampah dan dapat dipulihkan dalam 30 hari."
                      data-confirm-button="Pindahkan ke sampah">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="icon-btn sm danger"
                            aria-label="Hapus catatan {{ $note->title }}"
                            title="Hapus">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>
