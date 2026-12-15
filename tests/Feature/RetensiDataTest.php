<?php

namespace Tests\Feature;

use App\Models\InternalNote;
use App\Models\Report;
use App\Models\ReportFile;
use App\Models\Response;
use App\Models\User;
use App\Services\RetensiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PBI-21 (SAF-495): anonimisasi laporan ditutup 5 tahun dan penghapusan laporan dibatalkan 1 tahun.
 */
class RetensiDataTest extends TestCase
{
    use RefreshDatabase;

    /** Laporan dengan status akhir yang tercatat pada waktu tertentu. */
    private function laporanDitutup(string $status, $waktuTutup): Report
    {
        $report = Report::factory()->status($status)->create(['created_at' => $waktuTutup, 'updated_at' => $waktuTutup]);
        $report->statuses()->forceCreate(['status_baru' => 'diajukan', 'created_at' => $waktuTutup]);
        $report->statuses()->forceCreate(['status_baru' => $status, 'catatan' => 'Catatan rahasia petugas', 'created_at' => $waktuTutup]);

        return $report;
    }

    public function test_closed_report_is_anonymized_exactly_at_five_years(): void
    {
        $tepat = $this->laporanDitutup('selesai', now()->subYears(5));
        $kurangSehari = $this->laporanDitutup('ditolak', now()->subYears(5)->addDay());

        $hasil = app(RetensiData::class)->jalankan();

        $this->assertSame(1, $hasil['dianonimkan']);
        $this->assertTrue($tepat->fresh()->isAnonymized());
        $this->assertFalse($kurangSehari->fresh()->isAnonymized());
        $this->assertNotNull($kurangSehari->fresh()->user_id);
    }

    public function test_anonymization_removes_identity_and_content_but_keeps_statistics(): void
    {
        Storage::fake('bukti');
        $report = $this->laporanDitutup('selesai', now()->subYears(6));
        $petugas = User::factory()->petugas()->create();
        Storage::disk('bukti')->put($report->id.'/bukti.png', 'isi');
        ReportFile::create(['report_id' => $report->id, 'uploaded_by' => $report->user_id, 'nama_file' => 'bukti.png', 'path' => $report->id.'/bukti.png', 'mime' => 'image/png', 'ukuran' => 3]);
        Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Tanggapan pelapor']);
        InternalNote::create(['report_id' => $report->id, 'user_id' => $petugas->id, 'isi' => 'Catatan internal']);
        $statistik = $report->only(['category_id', 'unit_id', 'status', 'kode_tiket']);

        $this->artisan('safecampus:retensi')->assertSuccessful();

        $report->refresh();
        $this->assertNull($report->user_id);
        $this->assertSame(RetensiData::KRONOLOGI_DIANONIMKAN, $report->kronologi);
        $this->assertNull($report->terlapor_keterangan);
        $this->assertSame($statistik, $report->only(['category_id', 'unit_id', 'status', 'kode_tiket']));
        $this->assertSame(0, ReportFile::where('report_id', $report->id)->count());
        $this->assertSame(0, Response::where('report_id', $report->id)->count());
        $this->assertSame(0, InternalNote::where('report_id', $report->id)->count());
        $this->assertTrue($report->statuses->every(fn ($status) => $status->catatan === null));
        Storage::disk('bukti')->assertMissing($report->id.'/bukti.png');
        $this->assertSame('Data pelapor telah dihapus', $report->pelaporUntuk($petugas)['nama']);
    }

    public function test_active_reports_are_never_touched(): void
    {
        $aktif = Report::factory()->status('dalam_penanganan')->create(['created_at' => now()->subYears(10), 'updated_at' => now()->subYears(10)]);

        app(RetensiData::class)->jalankan();

        $this->assertFalse($aktif->fresh()->isAnonymized());
    }

    public function test_cancelled_report_is_deleted_exactly_at_one_year(): void
    {
        $tepat = $this->laporanDitutup('dibatalkan', now()->subYear());
        $kurangSehari = $this->laporanDitutup('dibatalkan', now()->subYear()->addDay());

        $hasil = app(RetensiData::class)->jalankan();

        $this->assertSame(1, $hasil['dihapus']);
        $this->assertModelMissing($tepat);
        $this->assertModelExists($kurangSehari);
        $this->assertDatabaseMissing('report_statuses', ['report_id' => $tepat->id]);
    }

    public function test_anonymized_report_disappears_from_reporter_list(): void
    {
        $report = $this->laporanDitutup('selesai', now()->subYears(5));
        $pelapor = $report->pelapor;

        app(RetensiData::class)->jalankan();

        $this->actingAs($pelapor)->get(route('laporan.index'))->assertDontSee($report->kode_tiket);
        $this->actingAs($pelapor)->get(route('laporan.show', $report))->assertNotFound();
    }

    public function test_petugas_sees_anonymized_notice(): void
    {
        $report = $this->laporanDitutup('selesai', now()->subYears(5));
        app(RetensiData::class)->jalankan();

        $this->actingAs(User::factory()->petugas()->create())
            ->get(route('petugas.laporan.show', $report))
            ->assertOk()
            ->assertSee('dusk="anonymized-notice"', false)
            ->assertSee(RetensiData::KRONOLOGI_DIANONIMKAN)
            ->assertSee('Data pelapor telah dihapus');
    }

    public function test_age_command_is_for_testing_only(): void
    {
        $report = Report::factory()->create();

        $this->artisan('uji:umur-laporan', ['kode' => $report->kode_tiket, '--tahun' => 5])->assertSuccessful();
        $this->assertTrue($report->fresh()->created_at->lte(now()->subYears(5)));

        $this->artisan('uji:umur-laporan', ['kode' => 'SC-TIDAK-ADA'])->assertFailed();
    }

    public function test_retention_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('safecampus:retensi')->assertSuccessful();
    }
}
