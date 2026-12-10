<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

// SAF-467: Ekspor rekap laporan CSV (khusus admin)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/rekap')
    ->name('admin.rekap.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'rekap'])->name('index');
        Route::get('/unduh', [DashboardController::class, 'exportCSV'])->name('export');
    });
