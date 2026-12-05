<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Keamanan akun oleh admin: reset kata sandi dan paksa keluar dari semua perangkat.
 * Rute dilindungi middleware role:admin (routes/pbi/18_user_security.php).
 */
class UserSecurityController extends Controller
{
    public function show(User $user): View
    {
        return view('admin.users.security', compact('user'));
    }

    /**
     * Membuat kata sandi sementara secara acak. Yang disimpan hanya hash-nya;
     * teks aslinya ditampilkan sekali kepada admin untuk disampaikan ke pengguna.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->rejectOwnAccount($request, $user)) {
            return $redirect;
        }

        $temporary = Str::password(10, symbols: false);

        $user->forceFill(['password' => Hash::make($temporary)])->save();
        $this->invalidateSessions($user);
        // Kata sandi sementara tidak pernah ditulis ke audit log.
        AuditLogger::record('Mereset kata sandi akun '.$user->email, 'pengguna');

        return redirect()->route('admin.users.security', $user)
            ->with('success', 'Kata sandi '.$user->nama.' berhasil direset dan semua sesinya diakhiri.')
            ->with('temporary_password', $temporary);
    }

    public function forceLogout(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->rejectOwnAccount($request, $user)) {
            return $redirect;
        }

        $this->invalidateSessions($user);
        AuditLogger::record('Memaksa keluar akun '.$user->email, 'pengguna');

        return redirect()->route('admin.users.security', $user)->with('success', $user->nama.' telah dikeluarkan dari semua perangkat.');
    }

    /**
     * Admin tidak memakai fitur ini untuk akunnya sendiri (gunakan menu Profil),
     * supaya tidak mengeluarkan dirinya sendiri secara tidak sengaja.
     */
    private function rejectOwnAccount(Request $request, User $user): ?RedirectResponse
    {
        if (! $user->is($request->user())) {
            return null;
        }

        AuditLogger::record('Mencoba mereset/memaksa keluar akun sendiri', 'pengguna', status: 'gagal');

        return redirect()->route('admin.users.security', $user)->with('error', 'Gunakan menu Profil untuk mengganti kata sandi akun Anda sendiri.');
    }

    /**
     * Mengakhiri semua sesi login pengguna:
     * - menghapus baris sesinya di tabel sessions (driver sesi database), dan
     * - mengganti remember_token agar cookie "Ingat saya" lama tidak bisa dipakai lagi.
     */
    private function invalidateSessions(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();

        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
