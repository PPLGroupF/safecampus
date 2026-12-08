<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function fakeSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'Tes',
            'payload' => base64_encode('a:0:{}'), 'last_activity' => now()->timestamp,
        ]);
    }

    public function test_admin_resets_password_with_hashed_temporary_password_and_ends_sessions(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->petugas()->create(['remember_token' => 'token-lama']);
        $this->fakeSession($user, 'sesi-laptop');
        $this->fakeSession($user, 'sesi-hp');
        $this->fakeSession($admin, 'sesi-admin');

        $response = $this->actingAs($admin)->put(route('admin.users.reset-password', $user))
            ->assertRedirect(route('admin.users.security', $user))->assertSessionHas('success');
        $temporary = $response->getSession()->get('temporary_password');

        $user->refresh();
        $this->assertSame(10, strlen($temporary));
        $this->assertTrue(Hash::check($temporary, $user->password));
        $this->assertNotSame($temporary, $user->password);
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertNotSame('token-lama', $user->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $admin->id)->count());
        $this->assertDatabaseHas('audit_logs', ['modul' => 'pengguna', 'aksi' => 'Mereset kata sandi akun '.$user->email, 'user_id' => $admin->id]);
        $this->assertDatabaseMissing('audit_logs', ['aksi' => $temporary]);

        // Kata sandi sementara tampil sekali (halaman setelah redirect), lalu tidak tampil lagi.
        $this->actingAs($admin)->get(route('admin.users.security', $user))->assertSee($temporary);
        $this->actingAs($admin)->get(route('admin.users.security', $user))->assertDontSee($temporary);
    }

    public function test_user_can_login_again_with_temporary_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->petugas()->create();

        $temporary = $this->actingAs($admin)->put(route('admin.users.reset-password', $user))->getSession()->get('temporary_password');
        auth()->logout();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $user->email, 'password' => $temporary])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_forces_logout(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->fakeSession($user, 'sesi-1');

        $this->actingAs($admin)->delete(route('admin.users.force-logout', $user))->assertSessionHas('success');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Memaksa keluar akun '.$user->email]);
    }

    public function test_admin_cannot_use_it_on_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $old = $admin->password;

        $this->actingAs($admin)->put(route('admin.users.reset-password', $admin))->assertSessionHas('error')->assertSessionMissing('temporary_password');
        $this->actingAs($admin)->delete(route('admin.users.force-logout', $admin))->assertSessionHas('error');
        $this->assertSame($old, $admin->fresh()->password);
        $this->assertDatabaseHas('audit_logs', ['status' => 'gagal', 'modul' => 'pengguna']);
    }

    public function test_only_admin_can_access(): void
    {
        $user = User::factory()->create();

        foreach ([User::factory()->petugas()->create(), User::factory()->create()] as $actor) {
            $this->actingAs($actor)->get(route('admin.users.security', $user))->assertForbidden();
            $this->actingAs($actor)->put(route('admin.users.reset-password', $user))->assertForbidden();
            $this->actingAs($actor)->delete(route('admin.users.force-logout', $user))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.security', $user))->assertOk()->assertSee('Reset Kata Sandi');
    }
}
