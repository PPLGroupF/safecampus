<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

/**
 * KHUSUS PENGUJIAN. Memundurkan waktu audit log yang teks aksinya memuat kata tertentu,
 * supaya retensi audit log 5 tahun bisa diuji tanpa menunggu.
 *
 * Contoh: php artisan uji:umur-log "Menambah kategori Retensi B" --tahun=5
 *
 * Perintah ini ditolak di server produksi.
 */
class UjiUmurLog extends Command
{
    protected $signature = 'uji:umur-log {cari : Potongan teks aksi audit log} {--tahun=0 : Mundur sekian tahun} {--hari=0 : Mundur sekian hari (negatif = maju)}';

    protected $description = 'KHUSUS PENGUJIAN: memundurkan waktu audit log';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah pengujian tidak boleh dijalankan di produksi.');

            return self::FAILURE;
        }

        $waktu = now()->subYears((int) $this->option('tahun'))->subDays((int) $this->option('hari'));

        // Lewat query builder karena model AuditLog menolak perubahan.
        $jumlah = AuditLog::query()
            ->where('aksi', 'like', '%'.$this->argument('cari').'%')
            ->toBase()
            ->update(['created_at' => $waktu]);

        if ($jumlah === 0) {
            $this->error('Tidak ada audit log yang cocok dengan "'.$this->argument('cari').'".');

            return self::FAILURE;
        }

        $this->info("{$jumlah} audit log diatur ke {$waktu->toDateTimeString()}.");

        return self::SUCCESS;
    }
}
