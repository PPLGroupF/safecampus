<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Services\PenandaTerlambat;
use Illuminate\Console\Command;

/**
 * PBI-23: menandai laporan yang belum ditangani minimal 3 hari dan mengirim notifikasi.
 * Terjadwal setiap jam (routes/console.php), dan bisa dijalankan manual:
 *   php artisan safecampus:cek-terlambat
 */
class CekLaporanTerlambat extends Command
{
    protected $signature = 'safecampus:cek-terlambat';

    protected $description = 'Menandai laporan Diajukan/Dalam Verifikasi yang tidak diperbarui minimal 3 hari dan mengirim notifikasi';

    public function handle(PenandaTerlambat $penanda): int
    {
        $jumlah = $penanda->jalankan();

        $this->info("{$jumlah} laporan baru ditandai terlambat (batas ".Report::BATAS_HARI_PENANGANAN.' hari).');

        return self::SUCCESS;
    }
}
