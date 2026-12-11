<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_downloads_csv_with_small_groups_hidden_and_audit(): void
    {
        $admin = User::factory()->admin()->create();
        $besar = Category::factory()->create(['nama_kategori' => 'Perundungan']);
        $kecil = Category::factory()->create(['nama_kategori' => 'Kekerasan Psikis']);
        Report::factory()->count(6)->status('selesai')->create(['category_id' => $besar->id]);
        Report::factory()->count(2)->status('diajukan')->create(['category_id' => $kecil->id]);

        $response = $this->actingAs($admin)->get(route('admin.rekap.export'));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=rekap-laporan-safecampus-', $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Kategori;Total;"Sedang diproses";Selesai;Ditolak', $csv);
        $this->assertStringContainsString('Perundungan;6;0;6;0', $csv);
        $this->assertStringContainsString('"Kekerasan Psikis";<5;<5;0;0', $csv);
        $this->assertStringContainsString('Total;8;<5;6;0', $csv);
        $this->assertStringNotContainsString('SC-', $csv);
        $this->assertDatabaseHas('audit_logs', ['modul' => 'rekap', 'aksi' => 'Mengekspor rekap laporan (CSV)', 'user_id' => $admin->id]);
    }

    public function test_preview_page_and_period_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = Category::factory()->create(['nama_kategori' => 'Perundungan']);
        Report::factory()->count(5)->create(['category_id' => $kategori->id, 'created_at' => now()->subMonths(3)]);
        Report::factory()->count(5)->create(['category_id' => $kategori->id]);

        $this->actingAs($admin)->get(route('admin.rekap.index'))->assertOk()->assertSee('Perundungan')->assertViewHas('rows', fn ($rows) => $rows[0][1] === '10');
        $this->actingAs($admin)->get(route('admin.rekap.index', ['dari' => now()->subWeek()->toDateString()]))
            ->assertViewHas('rows', fn ($rows) => $rows[0][1] === '5');

        $csv = $this->actingAs($admin)->get(route('admin.rekap.export', ['dari' => now()->subWeek()->toDateString()]))->streamedContent();
        $this->assertStringContainsString('Perundungan;5;5;0;0', $csv);

        $this->actingAs($admin)->get(route('admin.rekap.index', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
    }

    public function test_only_admin_can_export(): void
    {
        $this->get(route('admin.rekap.export'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->petugas()->create())->get(route('admin.rekap.export'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.rekap.index'))->assertForbidden();
        $this->assertDatabaseMissing('audit_logs', ['modul' => 'rekap']);
    }
}
