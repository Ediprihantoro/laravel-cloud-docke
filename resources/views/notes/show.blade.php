@extends('layouts.app')

@section('title', $note->title)

@section('content')
    <div class="page-head">
        <div class="page-title-group">
            <h1 class="page-title" style="overflow-wrap: anywhere;">{{ $note->title }}</h1>
            @if ($note->is_pinned)
                <span class="count-pill">Disematkan</span>
            @endif
            @if ($note->isArchived())
                <span class="count-pill">Diarsipkan</span>
            @endif
        </div>

        <div class="page-actions">
            <a class="btn btn-secondary btn-sm" href="{{ route('notes.index') }}">← Daftar</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('notes.export', ['note' => $note, 'format' => 'md']) }}">Ekspor .md</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('notes.export', ['note' => $note, 'format' => 'json']) }}">Ekspor .json</a>
            <a class="btn btn-primary btn-sm" href="{{ route('notes.edit', $note) }}">Ubah</a>
        </div>
    </div>

    <article class="panel-card" style="display: flex; flex-direction: column; gap: 18px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid var(--border); padding-bottom: 12px;">
            <div class="tag-list">
                @forelse ($note->tags as $tag)
                    <a class="tag-chip" data-tag-color="{{ $tag->color }}" href="{{ route('notes.index', ['tag' => $tag->name]) }}">
                        <span class="tag-dot" aria-hidden="true"></span>
                        <span>{{ $tag->name }}</span>
                    </a>
                @empty
                    <span style="font-size: 0.84rem; color: var(--text-muted);">Tanpa tag</span>
                @endforelse
            </div>

            <div style="display: flex; align-items: center; gap: 12px; font-size: 0.82rem; color: var(--text-muted);">
                @if ($checklists['total'] > 0)
                    <span class="count-pill" data-detail-progress="{{ $note->id }}">
                        {{ $checklists['completed'] }}/{{ $checklists['total'] }} selesai
                    </span>
                @endif
                <time datetime="{{ $note->updated_at->toIso8601String() }}"
                      title="{{ $note->updated_at->translatedFormat('l, d F Y \\p\\u\\k\\u\\l H.i') }}">
                    Diperbarui {{ $note->updated_at->diffForHumans() }}
                </time>
            </div>
        </div>

        @if (trim($renderedHtml) !== '')
            <div class="markdown-body">{!! $renderedHtml !!}</div>
        @else
            <p style="color: var(--text-muted); margin: 0;">Catatan ini belum memiliki isi.</p>
        @endif

        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 14px; border-top: 1px solid var(--border); flex-wrap: wrap;">
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <form method="POST" action="{{ route('notes.pin', $note) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-secondary btn-sm">
                        {{ $note->is_pinned ? 'Lepas sematan' : 'Sematkan' }}
                    </button>
                </form>

                @if ($note->isArchived())
                    <form method="POST" action="{{ route('notes.unarchive', $note) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-secondary btn-sm">Keluarkan dari arsip</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('notes.archive', $note) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-secondary btn-sm">Arsipkan</button>
                    </form>
                @endif
            </div>

            <form method="POST"
                  action="{{ route('notes.destroy', $note) }}"
                  data-confirm-title="Pindahkan ke sampah?"
                  data-confirm-message="Catatan &quot;{{ $note->title }}&quot; akan dipindahkan ke Sampah."
                  data-confirm-button="Pindahkan ke sampah">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
            </form>
        </div>
    </article>
@endsection
