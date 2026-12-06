@extends('layouts.app')

@section('title', 'Daftar Catatan')

@section('content')
    <div class="head">
        <h1>Daftar Catatan</h1>
        <a class="btn" href="{{ route('notes.create') }}">+ Catatan baru</a>
    </div>

    @if ($notes->isEmpty())
        <div class="empty">Belum ada catatan. Klik "Catatan baru" untuk membuat yang pertama.</div>
    @else
        <ul class="notes">
            @foreach ($notes as $note)
                <li class="card">
                    <div>
                        <h2>{{ $note->title }}</h2>
                        @if ($note->content)
                            <p>{{ str($note->content)->limit(160) }}</p>
                        @endif
                        <small>Diperbarui {{ $note->updated_at->diffForHumans() }}</small>
                    </div>
                    <div class="actions">
                        <a class="btn ghost small" href="{{ route('notes.edit', $note) }}">Ubah</a>
                        <form method="POST" action="{{ route('notes.destroy', $note) }}"
                              onsubmit="return confirm('Hapus catatan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger small">Hapus</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($notes->hasPages())
            <nav class="pager" aria-label="Halaman">
                @if ($notes->onFirstPage())
                    <span>« Sebelumnya</span>
                @else
                    <a href="{{ $notes->previousPageUrl() }}">« Sebelumnya</a>
                @endif

                <span>Halaman {{ $notes->currentPage() }} dari {{ $notes->lastPage() }}</span>

                @if ($notes->hasMorePages())
                    <a href="{{ $notes->nextPageUrl() }}">Berikutnya »</a>
                @else
                    <span>Berikutnya »</span>
                @endif
            </nav>
        @endif
    @endif
@endsection
