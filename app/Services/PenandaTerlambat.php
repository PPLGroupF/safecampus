<?php

namespace App\Services;

use App\Models\Report;
use App\Support\NotifikasiLaporan;
use Illuminate\Support\Carbon;

/**
 * Batas waktu penanganan laporan (PBI-23).
 *
 * Laporan berstatus Diajukan atau Dalam Verifikasi yang tidak diperbarui minimal 3 hari
 * ditandai terlambat, lalu petugas dan admin mendapat notifikasi (satu kali per keterlambatan).
 * "Diperbarui" berarti ada perubahan status terakhir (riwayat status). Saat status berubah,
 * tanda terlambat dihapus otomatis (lihat ReportStatus).
 *
 * Dijalankan otomatis setiap jam lewat perintah: php artisan safecampus:cek-terlambat
 */
class PenandaTerlambat
{
    /**
     * @return int jumlah laporan yang baru ditandai terlambat
     */
    public function jalankan(?Carbon $sekarang = null): int
    {
        $batas = ($sekarang ?? now())->copy()->subDays(Report::BATAS_HARI_PENANGANAN);
        $jumlah = 0;

        Report::query()
            ->whereIn('status', Report::STATUS_BELUM_DITANGANI)
            ->whereNull('terlambat_at')
            ->where('created_at', '<=', $batas)
            ->with('statuses')
            ->each(function (Report $report) use ($batas, &$jumlah) {
                if ($this->terakhirDiperbarui($report)->gt($batas)) {
                    return;
                }

                $report->forceFill(['terlambat_at' => now()])->saveQuietly();
                NotifikasiLaporan::terlambat($report);
                $jumlah++;
            });

        return $jumlah;
    }

    /** Waktu perubahan status terakhir. Laporan tanpa riwayat status memakai waktu dibuat. */
    public function terakhirDiperbarui(Report $report): Carbon
    {
        return $report->statuses->max('created_at') ?? $report->created_at;
    }
}
