<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Keamanan akun oleh admin: reset kata sandi dan paksa keluar dari semua perangkat.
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
        $temporary = Str::password(10, symbols: false);

        $user->forceFill(['password' => Hash::make($temporary)])->save();
        $this->invalidateSessions($user);

        return redirect()->route('admin.users.security', $user)
            ->with('success', 'Kata sandi '.$user->nama.' berhasil direset dan semua sesinya diakhiri.')
            ->with('temporary_password', $temporary);
    }

    public function forceLogout(Request $request, User $user): RedirectResponse
    {
        $this->invalidateSessions($user);

        return redirect()->route('admin.users.security', $user)->with('success', $user->nama.' telah dikeluarkan dari semua perangkat.');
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
