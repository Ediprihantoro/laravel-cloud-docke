@extends('layouts.app')

@section('title', 'Catatan Baru')

@section('content')
    <div class="page-head">
        <div class="page-title-group">
            <h1 class="page-title">Catatan Baru</h1>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('notes.index') }}">← Kembali ke daftar</a>
    </div>

    <form class="panel-card" method="POST" action="{{ route('notes.store') }}" data-note-form>
        @include('notes._form', [
            'prefix' => 'page',
            'note' => $note,
            'allTags' => $allTags,
            'submit' => 'Simpan catatan',
        ])
    </form>
@endsection
