<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Report;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function reports(int $count, array $attributes = [], string $status = 'diajukan'): void
    {
        Report::factory()->count($count)->status($status)->create($attributes);
    }

    public function test_admin_is_redirected_to_dashboard_and_sees_totals(): void
    {
        $admin = User::factory()->admin()->create();
        $this->reports(3);
        $this->reports(2, [], 'selesai');
        $this->reports(1, [], 'ditolak');
        $this->reports(4, [], 'dibatalkan');

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));

        $data = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->viewData('data');
        $this->assertSame(['total' => 6, 'aktif' => 3, 'selesai' => 2, 'ditolak' => 1], $data['ringkasan']);
    }

    public function test_small_category_and_unit_groups_are_hidden(): void
    {
        $admin = User::factory()->admin()->create();
        $besar = Category::factory()->create(['nama_kategori' => 'Kategori Besar']);
        $kecil = Category::factory()->create(['nama_kategori' => 'Kategori Kecil']);
        $unitBesar = Unit::factory()->create(['nama_unit' => 'Unit Besar']);
        $unitKecil = Unit::factory()->create(['nama_unit' => 'Unit Kecil']);
        $this->reports(6, ['category_id' => $besar->id, 'unit_id' => $unitBesar->id]);
        $this->reports(3, ['category_id' => $kecil->id, 'unit_id' => $unitKecil->id]);

        $data = $this->actingAs($admin)->get(route('admin.dashboard'))->viewData('data');
        $kategori = collect($data['per_kategori'])->keyBy('label');
        $unit = collect($data['per_unit'])->keyBy('label');

        $this->assertSame(6, $kategori['Kategori Besar']['jumlah']);
        $this->assertTrue($kategori['Kategori Kecil']['disembunyikan']);
        $this->assertNull($kategori['Kategori Kecil']['jumlah']);

        $this->assertSame(6, $unit['Unit Besar']['jumlah']);
        $this->assertTrue($unit['Unit Kecil']['disembunyikan'], 'Unit dengan kurang dari 5 laporan harus disembunyikan.');
        $this->assertNull($unit['Unit Kecil']['jumlah']);
    }

    public function test_dashboard_never_shows_identity_or_report_content(): void
    {
        $admin = User::factory()->admin()->create();
        $pelapor = User::factory()->create(['nama' => 'Nama Pelapor Rahasia']);
        $this->reports(5, ['user_id' => $pelapor->id, 'kronologi' => 'Kronologi rahasia untuk tes dashboard.']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Nama Pelapor Rahasia')
            ->assertDontSee('Kronologi rahasia')
            ->assertDontSee(Report::first()->kode_tiket);
    }

    public function test_period_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $this->reports(2, ['created_at' => now()->subMonths(2)]);
        $this->reports(3, ['created_at' => now()]);

        $data = $this->actingAs($admin)->get(route('admin.dashboard', ['dari' => now()->subDays(7)->toDateString()]))->viewData('data');
        $this->assertSame(3, $data['ringkasan']['total']);

        $this->actingAs($admin)->get(route('admin.dashboard', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
    }

    public function test_only_admin_can_open_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->petugas()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }
}
