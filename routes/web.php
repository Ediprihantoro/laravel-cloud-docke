<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/notes');

Route::post('/notes/preview', [NoteController::class, 'preview'])->name('notes.preview');
Route::delete('/notes/trash/empty', [NoteController::class, 'emptyTrash'])->name('notes.trash.empty');

Route::patch('/notes/{note}/pin', [NoteController::class, 'togglePin'])->name('notes.pin');
Route::patch('/notes/{note}/archive', [NoteController::class, 'archive'])->name('notes.archive');
Route::patch('/notes/{note}/unarchive', [NoteController::class, 'unarchive'])->name('notes.unarchive');
Route::patch('/notes/{id}/restore', [NoteController::class, 'restore'])->whereNumber('id')->name('notes.restore');
Route::delete('/notes/{id}/force', [NoteController::class, 'forceDestroy'])->whereNumber('id')->name('notes.force-destroy');
Route::patch('/notes/{note}/checklist', [NoteController::class, 'toggleChecklist'])->name('notes.checklist');

Route::get('/export', [ExportController::class, 'index'])->name('export');
Route::get('/notes/{note}/export', [ExportController::class, 'show'])->name('notes.export');

Route::resource('notes', NoteController::class);

Route::get('/info', InfoController::class)->name('info');
Route::get('/info/status', [InfoController::class, 'status'])->name('info.status');
