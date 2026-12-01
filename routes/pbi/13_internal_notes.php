<?php

use App\Http\Controllers\Petugas\InternalNoteController;
use Illuminate\Support\Facades\Route;

// SAF-417: Catatan internal petugas (pelapor dan admin tidak punya akses)
Route::middleware(['auth', 'role:petugas'])
    ->prefix('petugas')
    ->name('petugas.')
    ->group(function () {
        Route::get('/laporan/{report}/catatan', [InternalNoteController::class, 'index'])->name('catatan.index');
        Route::post('/laporan/{report}/catatan', [InternalNoteController::class, 'store'])->name('catatan.store');
        Route::put('/catatan/{note}', [InternalNoteController::class, 'update'])->name('catatan.update');
        Route::delete('/catatan/{note}', [InternalNoteController::class, 'destroy'])->name('catatan.destroy');
    });
