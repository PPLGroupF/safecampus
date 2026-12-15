<?php

use Illuminate\Support\Facades\Route;

// PBI-22: Kebijakan privasi pelaporan
// Dapat dibaca semua pengguna yang sudah login (mahasiswa, petugas, dan admin).
Route::middleware('auth')->group(function () {
    Route::view('/kebijakan-privasi', 'kebijakan-privasi')->name('kebijakan-privasi');
});
