@extends('layouts.app')

@section('title', 'Ubah Catatan')

@section('content')
    <div class="page-head">
        <div class="page-title-group">
            <h1 class="page-title">Ubah Catatan</h1>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('notes.index') }}">← Kembali ke daftar</a>
    </div>

    <form class="panel-card" method="POST" action="{{ route('notes.update', $note) }}" data-note-form>
        @method('PUT')
        @include('notes._form', [
            'prefix' => 'page',
            'note' => $note,
            'allTags' => $allTags,
            'submit' => 'Perbarui catatan',
        ])
    </form>
@endsection
