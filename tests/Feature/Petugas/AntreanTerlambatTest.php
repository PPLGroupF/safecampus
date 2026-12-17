<?php

namespace Tests\Feature\Petugas;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-23 (SAF-501): badge "Terlambat" dan filter laporan terlambat di antrean petugas.
 */
class AntreanTerlambatTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_shows_late_badge_only_for_late_reports(): void
    {
        $petugas = User::factory()->petugas()->create();
        $terlambat = Report::factory()->create(['terlambat_at' => now()]);
        $normal = Report::factory()->create();

        $this->actingAs($petugas)->get(route('petugas.antrean'))
            ->assertOk()
            ->assertSee('dusk="late-badge-'.$terlambat->id.'"', false)
            ->assertDontSee('dusk="late-badge-'.$normal->id.'"', false)
            ->assertSee('dusk="stat-terlambat"', false);
    }

    public function test_late_filter_shows_only_late_reports(): void
    {
        $petugas = User::factory()->petugas()->create();
        $terlambat = Report::factory()->status('dalam_verifikasi')->create(['terlambat_at' => now()]);
        $normal = Report::factory()->create();
        // Tanda lama pada laporan yang sudah ditangani tidak dihitung terlambat.
        $sudahDitangani = Report::factory()->status('dalam_penanganan')->create(['terlambat_at' => now()]);

        $response = $this->actingAs($petugas)->get(route('petugas.antrean', ['terlambat' => 1]))->assertOk();

        $this->assertSame([$terlambat->id], $response->viewData('reports')->pluck('id')->all());
        $this->assertSame(1, $response->viewData('jumlahTerlambat'));
        $response->assertDontSee($normal->kode_tiket)->assertDontSee($sudahDitangani->kode_tiket);
    }

    public function test_late_count_respects_assignment_visibility(): void
    {
        $petugas = User::factory()->petugas()->create();
        $lain = User::factory()->petugas()->create();
        Report::factory()->create(['terlambat_at' => now(), 'petugas_id' => $lain->id]);
        Report::factory()->create(['terlambat_at' => now(), 'petugas_id' => $petugas->id]);

        $this->actingAs($petugas)->get(route('petugas.antrean'))->assertViewHas('jumlahTerlambat', 1);
    }
}
