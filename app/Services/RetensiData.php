<?php

namespace App\Services;

use App\Models\InternalNote;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportFile;
use App\Models\ReportStatus;
use App\Models\Response;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Kebijakan retensi data laporan (PBI-21).
 *
 * - Laporan Selesai atau Ditolak yang sudah ditutup minimal 5 tahun dianonimkan.
 * - Laporan Dibatalkan yang berumur minimal 1 tahun (sejak dibatalkan) dihapus.
 *
 * Laporan yang dianonimkan tetap disimpan dengan kategori, unit, status, dan tanggalnya,
 * sehingga angka statistik dashboard tidak berubah.
 *
 * Dijalankan otomatis setiap hari lewat perintah: php artisan safecampus:retensi
 */
class RetensiData
{
    public const TAHUN_LAPORAN_DITUTUP = 5;
    public const TAHUN_LAPORAN_DIBATALKAN = 1;

    public const STATUS_DITUTUP = [Report::STATUS_SELESAI, Report::STATUS_DITOLAK];

    /** Pengganti kronologi pada laporan yang sudah dianonimkan. */
    public const KRONOLOGI_DIANONIMKAN = 'Isi laporan telah dihapus sesuai kebijakan retensi data.';

    /**
     * Menjalankan seluruh aturan retensi.
     *
     * @return array{dianonimkan: int, dihapus: int}
     */
    public function jalankan(?Carbon $sekarang = null): array
    {
        $sekarang ??= now();

        $dianonimkan = 0;
        $this->laporanDitutupKedaluwarsa($sekarang)->each(function (Report $report) use (&$dianonimkan) {
            $this->anonimkan($report);
            $dianonimkan++;
        });

        $dihapus = 0;
        $this->laporanDibatalkanKedaluwarsa($sekarang)->each(function (Report $report) use (&$dihapus) {
            $this->hapus($report);
            $dihapus++;
        });

        return ['dianonimkan' => $dianonimkan, 'dihapus' => $dihapus];
    }

    /** Laporan Selesai/Ditolak yang ditutup minimal 5 tahun lalu dan belum dianonimkan. */
    public function laporanDitutupKedaluwarsa(Carbon $sekarang): Builder
    {
        return $this->kedaluwarsa(self::STATUS_DITUTUP, $sekarang->copy()->subYears(self::TAHUN_LAPORAN_DITUTUP))
            ->whereNull('dianonimkan_at');
    }

    /** Laporan Dibatalkan yang dibatalkan minimal 1 tahun lalu. */
    public function laporanDibatalkanKedaluwarsa(Carbon $sekarang): Builder
    {
        return $this->kedaluwarsa([Report::STATUS_DIBATALKAN], $sekarang->copy()->subYears(self::TAHUN_LAPORAN_DIBATALKAN));
    }

    /**
     * Laporan berstatus akhir tertentu yang status akhirnya tercatat pada atau sebelum batas waktu.
     * Waktu status akhir diambil dari riwayat status. Laporan tanpa riwayat status memakai updated_at.
     */
    private function kedaluwarsa(array $statuses, Carbon $batas): Builder
    {
        return Report::query()
            ->whereIn('status', $statuses)
            ->where(fn (Builder $query) => $query
                ->whereHas('statuses', fn (Builder $riwayat) => $riwayat
                    ->whereIn('status_baru', $statuses)
                    ->where('created_at', '<=', $batas))
                ->orWhere(fn (Builder $tanpaRiwayat) => $tanpaRiwayat
                    ->whereDoesntHave('statuses', fn (Builder $riwayat) => $riwayat->whereIn('status_baru', $statuses))
                    ->where('updated_at', '<=', $batas)));
    }

    /**
     * Menghapus semua data yang bisa mengenali pelapor, tetapi menyimpan data statistik
     * (kategori, unit, status, dan tanggal laporan).
     */
    public function anonimkan(Report $report): void
    {
        $files = ReportFile::where('report_id', $report->id)->pluck('path')->all();

        DB::transaction(function () use ($report) {
            ReportFile::where('report_id', $report->id)->delete();
            Response::where('report_id', $report->id)->delete();
            InternalNote::where('report_id', $report->id)->delete();
            Schedule::where('report_id', $report->id)->delete();
            ReportStatus::where('report_id', $report->id)->update(['catatan' => null]);
            ReportAssignment::where('report_id', $report->id)->update(['alasan' => null]);

            $report->forceFill([
                'user_id' => null,
                'kronologi' => self::KRONOLOGI_DIANONIMKAN,
                'terlapor_keterangan' => null,
                'dianonimkan_at' => now(),
            ])->save();
        });

        Storage::disk('bukti')->delete($files);
    }

    /** Menghapus laporan beserta seluruh datanya (riwayat, bukti, tanggapan, catatan, jadwal). */
    public function hapus(Report $report): void
    {
        $files = ReportFile::where('report_id', $report->id)->pluck('path')->all();

        // Tabel turunan ikut terhapus lewat foreign key cascadeOnDelete.
        $report->delete();

        Storage::disk('bukti')->delete($files);
    }
}
