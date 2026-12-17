<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Report extends Model
{
    use HasFactory;

    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DALAM_VERIFIKASI = 'dalam_verifikasi';
    public const STATUS_PERLU_INFORMASI = 'perlu_informasi';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DALAM_PENANGANAN = 'dalam_penanganan';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    /** Label dan warna badge setiap status (Tabel 6). */
    public const STATUSES = [
        self::STATUS_DIAJUKAN => ['label' => 'Diajukan', 'color' => 'gray'],
        self::STATUS_DALAM_VERIFIKASI => ['label' => 'Dalam Verifikasi', 'color' => 'amber'],
        self::STATUS_PERLU_INFORMASI => ['label' => 'Perlu Informasi', 'color' => 'purple'],
        self::STATUS_DITOLAK => ['label' => 'Ditolak', 'color' => 'red'],
        self::STATUS_DALAM_PENANGANAN => ['label' => 'Dalam Penanganan', 'color' => 'blue'],
        self::STATUS_SELESAI => ['label' => 'Selesai', 'color' => 'green'],
        self::STATUS_DIBATALKAN => ['label' => 'Dibatalkan', 'color' => 'slate'],
    ];

    /**
     * Transisi status yang diizinkan untuk petugas (Tabel 6).
     * Ditolak, Selesai, dan Dibatalkan adalah status akhir.
     */
    public const TRANSITIONS = [
        self::STATUS_DIAJUKAN => [self::STATUS_DALAM_VERIFIKASI],
        self::STATUS_DALAM_VERIFIKASI => [self::STATUS_PERLU_INFORMASI, self::STATUS_DITOLAK, self::STATUS_DALAM_PENANGANAN],
        self::STATUS_PERLU_INFORMASI => [self::STATUS_DALAM_VERIFIKASI],
        self::STATUS_DALAM_PENANGANAN => [self::STATUS_SELESAI],
        self::STATUS_DITOLAK => [],
        self::STATUS_SELESAI => [],
        self::STATUS_DIBATALKAN => [],
    ];

    /**
     * Batas waktu penanganan (PBI-23): laporan berstatus Diajukan atau Dalam Verifikasi
     * yang tidak diperbarui selama 3 hari ditandai terlambat.
     */
    public const BATAS_HARI_PENANGANAN = 3;

    public const STATUS_BELUM_DITANGANI = [self::STATUS_DIAJUKAN, self::STATUS_DALAM_VERIFIKASI];

    public const MODE_TERIDENTIFIKASI = 'teridentifikasi';
    public const MODE_ANONIM = 'anonim';

    public const MODES = [
        self::MODE_TERIDENTIFIKASI => 'Teridentifikasi',
        self::MODE_ANONIM => 'Anonim ke Petugas',
    ];

    public const TERLAPOR_PERAN = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'tenaga_kependidikan' => 'Tenaga Kependidikan',
        'petugas_satgas' => 'Anggota Satgas PPKPT',
        'lainnya' => 'Lainnya',
        'tidak_diketahui' => 'Tidak diketahui',
    ];

    protected $fillable = [
        'user_id',
        'petugas_id',
        'category_id',
        'unit_id',
        'kode_tiket',
        'kronologi',
        'mode_identitas',
        'terlapor_peran',
        'terlapor_keterangan',
        'status',
    ];

    /**
     * Kronologi dan keterangan terlapor disimpan terenkripsi di basis data (NFR-01).
     * Isi kolom di MySQL tidak dapat dibaca tanpa APP_KEY.
     */
    protected function casts(): array
    {
        return [
            'kronologi' => 'encrypted',
            'terlapor_keterangan' => 'encrypted',
            'dianonimkan_at' => 'datetime',
            'terlambat_at' => 'datetime',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(ReportStatus::class)->orderBy('created_at')->orderBy('id');
    }

    /** Riwayat penugasan, terbaru di atas. */
    public function assignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class)->latest()->latest('id');
    }

    /**
     * Menugaskan laporan ke petugas. Penugasan lama dinonaktifkan dan tetap tersimpan sebagai riwayat.
     */
    public function assignTo(User $petugas, ?User $by = null, ?string $alasan = null): ReportAssignment
    {
        return DB::transaction(function () use ($petugas, $by, $alasan) {
            $this->assignments()->where('aktif', true)->update(['aktif' => false]);
            $this->update(['petugas_id' => $petugas->id]);

            return $this->assignments()->create([
                'petugas_id' => $petugas->id,
                'ditugaskan_oleh' => $by?->id,
                'alasan' => $alasan,
                'aktif' => true,
            ]);
        });
    }

    /**
     * Mencabut penugasan aktif. Laporan kembali ke antrean bersama (tanpa penanggung jawab).
     */
    public function revokeAssignment(?User $by = null): void
    {
        DB::transaction(function () use ($by) {
            $this->assignments()->where('aktif', true)->update([
                'aktif' => false,
                'dicabut_at' => now(),
                'dicabut_oleh' => $by?->id,
            ]);
            $this->update(['petugas_id' => null]);
        });
    }

    /**
     * Laporan yang boleh dibuka seorang petugas:
     * - laporan yang belum ditugaskan ke siapa pun (masih di antrean bersama), atau
     * - laporan yang penugasan aktifnya adalah petugas tersebut.
     * Laporan yang dibatalkan pelapor tidak ditangani.
     */
    public function scopeVisibleToPetugas(Builder $query, User $petugas): Builder
    {
        return $query->where('status', '!=', self::STATUS_DIBATALKAN)
            ->where(fn (Builder $inner) => $inner->whereNull('petugas_id')->orWhere('petugas_id', $petugas->id));
    }

    public function isVisibleToPetugas(User $petugas): bool
    {
        return $petugas->isPetugas()
            && static::query()->visibleToPetugas($petugas)->whereKey($this->id)->exists();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status]['color'] ?? 'gray';
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->mode_identitas] ?? $this->mode_identitas;
    }

    public function terlaporPeranLabel(): string
    {
        return self::TERLAPOR_PERAN[$this->terlapor_peran] ?? $this->terlapor_peran;
    }

    /**
     * Pelapor boleh mengubah atau membatalkan laporan selama belum diverifikasi petugas.
     */
    public function isEditableByReporter(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    /**
     * Mengubah status sekaligus mencatat riwayatnya pada report_statuses.
     * $by kosong berarti perubahan dilakukan oleh sistem.
     */
    public function changeStatus(string $status, ?User $by = null, ?string $catatan = null): ReportStatus
    {
        return DB::transaction(function () use ($status, $by, $catatan) {
            $this->update(['status' => $status]);

            return $this->statuses()->create([
                'diubah_oleh' => $by?->id,
                'status_baru' => $status,
                'catatan' => $catatan,
            ]);
        });
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isAnonymous(): bool
    {
        return $this->mode_identitas === self::MODE_ANONIM;
    }

    /**
     * Laporan ditandai terlambat dan statusnya masih belum ditangani (PBI-23).
     */
    public function isTerlambat(): bool
    {
        return $this->terlambat_at !== null && in_array($this->status, self::STATUS_BELUM_DITANGANI, true);
    }

    /** Laporan yang sedang terlambat ditangani. */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->whereNotNull('terlambat_at')->whereIn('status', self::STATUS_BELUM_DITANGANI);
    }

    /**
     * Laporan yang sudah dianonimkan oleh kebijakan retensi data (PBI-21):
     * tidak lagi terhubung ke akun pelapor dan isinya sudah dihapus.
     */
    public function isAnonymized(): bool
    {
        return $this->dianonimkan_at !== null;
    }

    /**
     * Identitas pelapor sesuai siapa yang melihat (penyamaran identitas).
     *
     * - Pelapor sendiri selalu melihat identitasnya.
     * - Petugas melihat identitas hanya jika mode Teridentifikasi.
     * - Admin dan pihak lain tidak pernah melihat identitas pelapor.
     * - Jika identitas disembunyikan, unit asal pelapor juga disembunyikan.
     *
     * @return array{anonim: bool, nama: string, nim: ?string, email: ?string, unit: ?string}
     */
    public function pelaporUntuk(?User $viewer): array
    {
        // Laporan yang sudah dianonimkan tidak lagi memiliki data pelapor sama sekali.
        if ($this->isAnonymized()) {
            return ['anonim' => true, 'nama' => 'Data pelapor telah dihapus', 'nim' => null, 'email' => null, 'unit' => null];
        }

        $isOwner = $viewer && $viewer->id === $this->user_id;
        $canSeeIdentity = $isOwner || ($viewer?->isPetugas() && ! $this->isAnonymous());

        if (! $canSeeIdentity) {
            return [
                'anonim' => true,
                'nama' => $this->isAnonymous() ? 'Pelapor Anonim' : 'Pelapor',
                'nim' => null,
                'email' => null,
                // Sesuai Tabel 7: pada mode anonim petugas hanya melihat kode tiket, kategori,
                // kronologi, dan bukti. Unit asal disembunyikan karena di unit kecil bisa
                // mempersempit siapa pelapornya.
                'unit' => null,
            ];
        }

        $pelapor = $this->pelapor;

        return [
            'anonim' => false,
            'nama' => $pelapor->nama,
            'nim' => $pelapor->nim,
            'email' => $pelapor->email,
            'unit' => $this->unit?->nama_unit,
        ];
    }
}
