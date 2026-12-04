<?php

use App\Http\Controllers\Admin\UserSecurityController;
use Illuminate\Support\Facades\Route;

// SAF-430: Reset kata sandi dan paksa keluar (khusus admin)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/pengguna')
    ->name('admin.users.')
    ->group(function () {
        Route::get('/{user}/keamanan', [UserSecurityController::class, 'show'])->name('security');
        Route::put('/{user}/kata-sandi', [UserSecurityController::class, 'resetPassword'])->name('reset-password');
        Route::delete('/{user}/sesi', [UserSecurityController::class, 'forceLogout'])->name('force-logout');
    });
