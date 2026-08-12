<?php declare(strict_types=1);
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NoteController::class, 'index'])->name('notes.index');

Route::get('/notes/search', [NoteController::class, 'search'])->name('notes.search');
Route::get('/notes/{note}', [NoteController::class, 'show'])->whereNumber('note')->name('notes.show');
Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
Route::post('/notes/{note}/delete', [NoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');
