<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\Unit;
use App\Models\User;
use App\Services\RetensiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PBI-21 (SAF-496): retensi audit log 5 tahun dan statistik dashboard tetap utuh setelah anonimisasi.
 */
class RetensiAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function log(string $aksi, $waktu): AuditLog
    {
        $log = AuditLog::create(['aksi' => $aksi, 'modul' => 'kategori', 'status' => 'berhasil']);
        DB::table('audit_logs')->where('id', $log->id)->update(['created_at' => $waktu]);

        return $log;
    }

    public function test_audit_log_is_deleted_exactly_at_five_years(): void
    {
        $tepat = $this->log('Log tepat 5 tahun', now()->subYears(5));
        $kurangSehari = $this->log('Log 5 tahun kurang 1 hari', now()->subYears(5)->addDay());
        $baru = $this->log('Log baru', now());

        $hasil = app(RetensiData::class)->jalankan();

        $this->assertSame(1, $hasil['log_dihapus']);
        $this->assertDatabaseMissing('audit_logs', ['id' => $tepat->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $kurangSehari->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $baru->id]);
    }

    public function test_retention_run_is_recorded_in_audit_log_as_system(): void
    {
        $this->log('Log lama', now()->subYears(6));

        $this->artisan('safecampus:retensi')
            ->expectsOutputToContain('1 audit log dihapus')
            ->assertSuccessful();

        $this->assertDatabaseHas('audit_logs', [
            'modul' => 'retensi',
            'user_id' => null,
            'aksi' => 'Retensi data: 0 laporan dianonimkan, 0 laporan dibatalkan dihapus, 1 audit log dihapus',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.audit-logs.index', ['modul' => 'retensi']))
            ->assertOk()
            ->assertSee('Retensi Data')
            ->assertSee('Sistem');
    }

    public function test_retention_without_changes_is_not_recorded(): void
    {
        app(RetensiData::class)->jalankan();

        $this->assertDatabaseMissing('audit_logs', ['modul' => 'retensi']);
    }

    public function test_dashboard_statistics_do_not_change_after_anonymization(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = Category::factory()->create();
        $unit = Unit::factory()->create();
        $waktu = now()->subYears(6);

        foreach (['selesai', 'selesai', 'ditolak', 'selesai', 'ditolak', 'selesai'] as $status) {
            $report = Report::factory()->status($status)->create([
                'category_id' => $kategori->id, 'unit_id' => $unit->id, 'created_at' => $waktu, 'updated_at' => $waktu,
            ]);
            $report->statuses()->forceCreate(['status_baru' => $status, 'created_at' => $waktu]);
        }

        $periode = ['dari' => $waktu->copy()->subDay()->toDateString(), 'sampai' => $waktu->copy()->addDay()->toDateString()];
        $sebelum = $this->actingAs($admin)->get(route('admin.dashboard', $periode))->viewData('data');

        $hasil = app(RetensiData::class)->jalankan();

        $this->assertSame(6, $hasil['dianonimkan']);
        $sesudah = $this->actingAs($admin)->get(route('admin.dashboard', $periode))->viewData('data');
        $this->assertSame(6, $sesudah['ringkasan']['total']);
        $this->assertSame($sebelum['ringkasan'], $sesudah['ringkasan']);
        $this->assertSame($sebelum['per_status'], $sesudah['per_status']);
        $this->assertSame($sebelum['per_kategori'], $sesudah['per_kategori']);
        $this->assertSame($sebelum['per_unit'], $sesudah['per_unit']);
    }

    public function test_age_log_command_is_for_testing_only(): void
    {
        $this->log('Menambah kategori Uji Umur', now());

        $this->artisan('uji:umur-log', ['cari' => 'Uji Umur', '--tahun' => 5])->assertSuccessful();
        $this->assertTrue(AuditLog::where('aksi', 'like', '%Uji Umur%')->first()->created_at->lte(now()->subYears(5)));

        $this->artisan('uji:umur-log', ['cari' => 'tidak ada'])->assertFailed();
    }
}
