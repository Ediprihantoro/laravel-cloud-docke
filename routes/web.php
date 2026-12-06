<?php

use App\Http\Controllers\InfoController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/notes');

Route::resource('notes', NoteController::class)->except('show');

Route::get('/info', InfoController::class)->name('info');
