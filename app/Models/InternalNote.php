<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan internal petugas pada sebuah laporan.
 * Hanya untuk petugas Satgas; pelapor dan admin tidak dapat melihatnya.
 */
class InternalNote extends Model
{
    protected $fillable = [
        'report_id',
        'user_id',
        'isi',
    ];

    protected function casts(): array
    {
        return [
            // Isi catatan terenkripsi di basis data (NFR-01).
            'isi' => 'encrypted',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Catatan milik sebuah laporan, terbaru di atas. */
    public function scopeForReport(Builder $query, Report $report): Builder
    {
        return $query->where('report_id', $report->id)->latest()->latest('id');
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function wasEdited(): bool
    {
        return $this->updated_at && $this->created_at && $this->updated_at->gt($this->created_at);
    }
}
