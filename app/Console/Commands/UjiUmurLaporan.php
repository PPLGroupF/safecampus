<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\ReportStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * KHUSUS PENGUJIAN. Memundurkan waktu sebuah laporan supaya fitur berbasis waktu
 * (retensi data, laporan terlambat) bisa diuji tanpa menunggu bertahun-tahun.
 *
 * Contoh: laporan seolah-olah dibuat dan ditutup tepat 5 tahun lalu
 *   php artisan uji:umur-laporan SC-20261214-ABCDE --tahun=5
 * Contoh: 5 tahun kurang 1 hari (nilai negatif memajukan waktu)
 *   php artisan uji:umur-laporan SC-20261214-ABCDE --tahun=5 --hari=-1
 *
 * Waktu dibuat, waktu diperbarui, dan seluruh riwayat status laporan diatur ke waktu tersebut.
 * Perintah ini ditolak di server produksi.
 */
class UjiUmurLaporan extends Command
{
    protected $signature = 'uji:umur-laporan {kode : Kode tiket laporan} {--tahun=0 : Mundur sekian tahun} {--hari=0 : Mundur sekian hari (negatif = maju)}';

    protected $description = 'KHUSUS PENGUJIAN: memundurkan waktu laporan dan riwayat statusnya';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah pengujian tidak boleh dijalankan di produksi.');

            return self::FAILURE;
        }

        $report = Report::where('kode_tiket', $this->argument('kode'))->first();

        if (! $report) {
            $this->error('Laporan '.$this->argument('kode').' tidak ditemukan.');

            return self::FAILURE;
        }

        $waktu = now()->subYears((int) $this->option('tahun'))->subDays((int) $this->option('hari'));

        DB::transaction(function () use ($report, $waktu) {
            // Lewat query builder supaya timestamps tidak diperbarui ulang oleh Eloquent.
            Report::whereKey($report->id)->toBase()->update(['created_at' => $waktu, 'updated_at' => $waktu]);
            ReportStatus::where('report_id', $report->id)->toBase()->update(['created_at' => $waktu]);
        });

        $this->info("Waktu laporan {$report->kode_tiket} diatur ke {$waktu->toDateTimeString()}.");

        return self::SUCCESS;
    }
}
