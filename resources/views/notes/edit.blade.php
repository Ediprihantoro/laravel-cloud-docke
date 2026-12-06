@extends('layouts.app')

@section('title', 'Ubah Catatan')

@section('content')
    <div class="head">
        <h1>Ubah Catatan</h1>
    </div>

    <form class="panel" method="POST" action="{{ route('notes.update', $note) }}">
        @method('PUT')
        @include('notes._form', ['submit' => 'Perbarui'])
    </form>
@endsection
