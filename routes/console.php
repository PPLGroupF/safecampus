<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
|--------------------------------------------------------------------------
| Jadwal tugas otomatis
|--------------------------------------------------------------------------
| Di server, cukup satu cron yang menjalankan "php artisan schedule:run" setiap menit.
| Di laptop, jalankan "php artisan schedule:work", atau panggil perintahnya langsung.
*/

// PBI-21: retensi data laporan, setiap hari pukul 01.00.
Schedule::command('safecampus:retensi')->dailyAt('01:00');

// PBI-23: tandai laporan yang belum ditangani lebih dari 3 hari, setiap jam.
Schedule::command('safecampus:cek-terlambat')->hourly();
