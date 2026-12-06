@extends('layouts.app')

@section('title', 'Catatan Baru')

@section('content')
    <div class="head">
        <h1>Catatan Baru</h1>
    </div>

    <form class="panel" method="POST" action="{{ route('notes.store') }}">
        @include('notes._form', ['submit' => 'Simpan'])
    </form>
@endsection
