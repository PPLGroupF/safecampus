<x-app-layout>
    <x-slot name="title">Keamanan Akun</x-slot>

    <x-page-header title="Keamanan Akun" :subtitle="$user->nama.' · '.$user->email" :back="route('admin.users.index')" />

    @if ($user->is(auth()->user()))
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" dusk="own-account-warning">
            <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
            Ini akun Anda sendiri. Untuk mengganti kata sandi, gunakan menu Profil.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Reset Kata Sandi" subtitle="Gunakan saat pengguna lupa kata sandi atau akunnya diduga disalahgunakan.">
                @if (session('temporary_password'))
                    <div class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4" dusk="temporary-password-box">
                        <div class="text-sm font-semibold text-green-900">Kata sandi sementara untuk {{ $user->nama }}</div>
                        <div class="mt-2 inline-block rounded-lg bg-white px-3 py-2 font-mono text-lg font-bold tracking-wider text-gray-900 ring-1 ring-green-200" dusk="temporary-password">{{ session('temporary_password') }}</div>
                        <p class="mt-2 text-xs text-green-800">Kata sandi ini hanya ditampilkan sekali. Sampaikan kepada pengguna melalui jalur yang aman dan minta pengguna menggantinya di menu Profil setelah masuk.</p>
                    </div>
                @endif

                <p class="text-sm text-gray-600">Sistem akan membuat kata sandi sementara secara acak. Kata sandi lama langsung tidak berlaku.</p>

                <div class="mt-4 flex items-start gap-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                    <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Kata sandi disimpan dalam bentuk hash dan tidak dapat dilihat kembali setelah halaman ini ditutup. Setelah direset, pengguna langsung dikeluarkan dari semua perangkat.</span>
                </div>

                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="mt-4 flex justify-end"
                      onsubmit="return confirm('Reset kata sandi {{ $user->nama }}? Kata sandi lama tidak akan berlaku lagi.')">
                    @csrf
                    @method('PUT')
                    <x-btn icon="lock" dusk="submit-reset-password">Buat Kata Sandi Sementara</x-btn>
                </form>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Sesi Login">
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-gray-900" dusk="active-sessions">{{ $user->activeSessionCount() }}</span>
                    <span class="text-sm text-gray-500">sesi aktif</span>
                </div>
                @if (config('session.driver') !== 'database')
                    <p class="mt-2 text-xs text-amber-700">Jumlah sesi dan Paksa Keluar membutuhkan SESSION_DRIVER=database di file .env.</p>
                @endif
                <p class="mt-3 text-sm text-gray-600">Keluarkan pengguna dari semua perangkat tanpa mengubah kata sandinya, misalnya saat perangkatnya hilang.</p>

                <form method="POST" action="{{ route('admin.users.force-logout', $user) }}" class="mt-4"
                      onsubmit="return confirm('Keluarkan {{ $user->nama }} dari semua perangkat?')">
                    @csrf
                    @method('DELETE')
                    <x-btn variant="danger" icon="logout" dusk="submit-force-logout">Paksa Keluar</x-btn>
                </form>
            </x-card>

            <x-card title="Informasi Akun">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Peran</dt>
                        <dd class="font-medium text-gray-900">{{ $user->roleLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Status</dt>
                        <dd>
                            @if ($user->is_active)
                                <x-badge color="green">Aktif</x-badge>
                            @else
                                <x-badge color="slate">Nonaktif</x-badge>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>
</x-app-layout>
