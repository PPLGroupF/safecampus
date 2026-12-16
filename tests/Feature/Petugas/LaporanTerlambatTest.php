<?php

namespace Tests\Feature\Petugas;

use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use App\Services\PenandaTerlambat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-23 (SAF-500): penanda laporan terlambat 3 hari dan notifikasi ke petugas/admin.
 */
class LaporanTerlambatTest extends TestCase
{
    use RefreshDatabase;

    /** Laporan yang status terakhirnya tercatat sekian hari lalu. */
    private function laporan(string $status, int $hari, array $atribut = []): Report
    {
        $waktu = now()->subDays($hari);
        $report = Report::factory()->status($status)->create($atribut + ['created_at' => $waktu, 'updated_at' => $waktu]);
        $report->statuses()->forceCreate(['status_baru' => $status, 'created_at' => $waktu]);

        return $report;
    }

    public function test_report_is_late_exactly_at_three_days(): void
    {
        $duaHari = $this->laporan('diajukan', 2);
        $tigaHari = $this->laporan('diajukan', 3);
        $verifikasi = $this->laporan('dalam_verifikasi', 4);

        $jumlah = app(PenandaTerlambat::class)->jalankan();

        $this->assertSame(2, $jumlah);
        $this->assertFalse($duaHari->fresh()->isTerlambat());
        $this->assertTrue($tigaHari->fresh()->isTerlambat());
        $this->assertTrue($verifikasi->fresh()->isTerlambat());
        $this->assertSame([$tigaHari->id, $verifikasi->id], Report::terlambat()->orderBy('id')->pluck('id')->all());
    }

    public function test_other_statuses_are_never_late(): void
    {
        foreach (['perlu_informasi', 'dalam_penanganan', 'selesai', 'ditolak', 'dibatalkan'] as $status) {
            $this->laporan($status, 10);
        }

        $this->assertSame(0, app(PenandaTerlambat::class)->jalankan());
    }

    public function test_late_report_notifies_assigned_petugas_and_admins_once(): void
    {
        $petugas = User::factory()->petugas()->create();
        $petugasLain = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $report = $this->laporan('dalam_verifikasi', 3, ['petugas_id' => $petugas->id]);

        $this->artisan('safecampus:cek-terlambat')->expectsOutputToContain('1 laporan baru ditandai terlambat')->assertSuccessful();
        $this->artisan('safecampus:cek-terlambat')->expectsOutputToContain('0 laporan baru ditandai terlambat')->assertSuccessful();

        $pesan = 'Laporan '.$report->kode_tiket.' belum ditangani lebih dari 3 hari.';
        $this->assertSame(1, Notification::where('user_id', $petugas->id)->where('pesan', $pesan)->count());
        $this->assertSame(0, Notification::where('user_id', $petugasLain->id)->count());
        $this->assertSame(1, Notification::where('user_id', $admin->id)->where('pesan', $pesan)->whereNull('url')->count());
        $this->assertSame(0, Notification::where('user_id', $report->user_id)->count());
    }

    public function test_unassigned_late_report_notifies_all_active_petugas(): void
    {
        $petugas = User::factory()->petugas()->count(2)->create();
        $nonaktif = User::factory()->petugas()->create(['is_active' => false]);
        $this->laporan('diajukan', 5);

        app(PenandaTerlambat::class)->jalankan();

        foreach ($petugas as $item) {
            $this->assertSame(1, Notification::where('user_id', $item->id)->count());
        }
        $this->assertSame(0, Notification::where('user_id', $nonaktif->id)->count());
    }

    public function test_status_change_clears_late_mark(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = $this->laporan('diajukan', 3);
        app(PenandaTerlambat::class)->jalankan();
        $this->assertTrue($report->fresh()->isTerlambat());

        // Petugas membuka laporan: status otomatis menjadi Dalam Verifikasi.
        $this->actingAs($petugas)->get(route('petugas.laporan.show', $report))->assertOk();

        $this->assertNull($report->fresh()->terlambat_at);
        $this->assertSame(0, app(PenandaTerlambat::class)->jalankan());
    }

    public function test_late_check_is_scheduled_hourly(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('safecampus:cek-terlambat')->assertSuccessful();
    }
}
