<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

// SAF-461: Dashboard agregat (khusus admin)
// Petugas dan mahasiswa ditolak (403). Setelah route ini ada, admin otomatis diarahkan ke dashboard saat login.
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });
