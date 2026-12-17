<?php

namespace App\Models;

use App\Support\NotifikasiLaporan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perubahan status laporan (timeline).
 */
class ReportStatus extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'report_id',
        'diubah_oleh',
        'status_baru',
        'catatan',
    ];

    /**
     * Setiap perubahan status oleh petugas otomatis mengirim notifikasi ke pelapor.
     * Perubahan status juga berarti laporan sudah ditangani, sehingga tanda terlambat dihapus (PBI-23).
     */
    protected static function booted(): void
    {
        static::created(function (ReportStatus $status) {
            Report::whereKey($status->report_id)->whereNotNull('terlambat_at')->toBase()->update(['terlambat_at' => null]);
            NotifikasiLaporan::statusBerubah($status);
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            // Catatan status (misalnya alasan penolakan) disimpan terenkripsi.
            'catatan' => 'encrypted',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public function statusLabel(): string
    {
        return Report::STATUSES[$this->status_baru]['label'] ?? $this->status_baru;
    }

    public function statusColor(): string
    {
        return Report::STATUSES[$this->status_baru]['color'] ?? 'gray';
    }
}
