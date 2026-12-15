<?php

namespace App\Console\Commands;

use App\Services\RetensiData;
use Illuminate\Console\Command;

/**
 * PBI-21: menjalankan kebijakan retensi data laporan.
 * Terjadwal setiap hari (routes/console.php), dan bisa dijalankan manual:
 *   php artisan safecampus:retensi
 */
class JalankanRetensiData extends Command
{
    protected $signature = 'safecampus:retensi';

    protected $description = 'Menganonimkan laporan yang ditutup minimal 5 tahun, menghapus laporan dibatalkan minimal 1 tahun, dan menghapus audit log minimal 5 tahun';

    public function handle(RetensiData $retensi): int
    {
        $hasil = $retensi->jalankan();

        $this->info("Retensi data selesai: {$hasil['dianonimkan']} laporan dianonimkan, {$hasil['dihapus']} laporan dibatalkan dihapus, {$hasil['log_dihapus']} audit log dihapus.");

        return self::SUCCESS;
    }
}
