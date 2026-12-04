<?php

use App\Http\Controllers\ResponseController;
use Illuminate\Support\Facades\Route;

// SAF-450: Balasan petugas untuk tanggapan pelapor
Route::middleware(['auth', 'role:petugas'])
    ->prefix('petugas')
    ->name('petugas.tanggapan.')
    ->group(function () {
        Route::post('/tanggapan/{response}/balas', [ResponseController::class, 'reply'])->name('reply');
    });
