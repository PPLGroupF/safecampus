<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [
        self::ROLE_MAHASISWA => 'Mahasiswa',
        self::ROLE_PETUGAS => 'Petugas Satgas',
        self::ROLE_ADMIN => 'Admin',
    ];

    protected $fillable = [
        'unit_id',
        'nama',
        'nim',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** Laporan yang dibuat pengguna ini sebagai pelapor. */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Notifikasi dalam aplikasi milik pengguna ini (terbaru di atas).
     * Sengaja tidak bernama notifications() karena nama itu dipakai trait Notifiable bawaan Laravel.
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notification::class)->latest()->latest('id');
    }

    /** Jumlah notifikasi yang belum dibaca, ditampilkan pada ikon lonceng di topbar. */
    public function unreadNotificationCount(): int
    {
        return $this->notifikasi()->unread()->count();
    }

    /**
     * Jumlah sesi login yang masih tersimpan untuk pengguna ini.
     * Hanya akurat jika SESSION_DRIVER=database (lihat .env.example).
     */
    public function activeSessionCount(): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->count();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
