<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return $override + [
            'jenis' => 'konseling',
            'waktu' => now()->addDays(3)->format('Y-m-d H:i'),
            'lokasi' => 'Ruang Satgas PPKPT',
            'catatan' => 'Bawa kartu mahasiswa.',
        ];
    }

    public function test_officer_creates_schedule_and_reporter_is_notified(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();

        $this->actingAs($petugas)->post(route('petugas.jadwal.store', $report), $this->payload())->assertSessionHas('success');

        $schedule = Schedule::sole();
        $this->assertSame('menunggu', $schedule->status);
        $this->assertSame($petugas->id, $schedule->petugas_id);
        $this->assertStringNotContainsString('kartu', DB::table('schedules')->value('catatan'));
        $this->assertDatabaseHas('notifications', ['user_id' => $report->user_id, 'judul' => 'Jadwal pendampingan baru']);
        $this->assertDatabaseHas('audit_logs', ['modul' => 'pendampingan', 'kode_tiket' => $report->kode_tiket, 'aksi' => 'Membuat jadwal Konseling']);

        $this->actingAs($report->pelapor)->get(route('laporan.show', $report))
            ->assertSee('Ruang Satgas PPKPT')->assertSee('Konfirmasi Hadir');
    }

    public function test_schedule_requires_handling_status_and_valid_data(): void
    {
        $petugas = User::factory()->petugas()->create();
        $verifikasi = Report::factory()->status('dalam_verifikasi')->create();
        $penanganan = Report::factory()->status('dalam_penanganan')->create();

        $this->actingAs($petugas)->post(route('petugas.jadwal.store', $verifikasi), $this->payload())->assertSessionHasErrors('waktu');
        $this->actingAs($petugas)->post(route('petugas.jadwal.store', $penanganan), $this->payload(['waktu' => now()->subDay()->format('Y-m-d H:i')]))->assertSessionHasErrors('waktu');
        $this->actingAs($petugas)->post(route('petugas.jadwal.store', $penanganan), $this->payload(['lokasi' => '']))->assertSessionHasErrors('lokasi');
        $this->actingAs($petugas)->post(route('petugas.jadwal.store', $penanganan), $this->payload(['jenis' => 'pesta']))->assertSessionHasErrors('jenis');
        $this->assertSame(0, Schedule::count());
    }

    public function test_reporter_confirms_and_officer_is_notified(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $schedule = Schedule::create($this->payload() + ['report_id' => $report->id, 'petugas_id' => $petugas->id]);

        $this->actingAs(User::factory()->create())->patch(route('laporan.jadwal.konfirmasi', $schedule))->assertNotFound();

        $this->actingAs($report->pelapor)->patch(route('laporan.jadwal.konfirmasi', $schedule))->assertSessionHas('success');
        $this->assertSame('dikonfirmasi', $schedule->fresh()->status);
        $this->assertNotNull($schedule->fresh()->dikonfirmasi_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $petugas->id, 'judul' => 'Jadwal dikonfirmasi pelapor']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Mengonfirmasi jadwal pendampingan', 'user_id' => null]);
    }

    public function test_changing_time_requires_reconfirmation(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $schedule = Schedule::create($this->payload() + ['report_id' => $report->id, 'petugas_id' => $petugas->id, 'status' => 'dikonfirmasi', 'dikonfirmasi_at' => now()]);

        $this->actingAs($petugas)->put(route('petugas.jadwal.update', $schedule), $this->payload(['waktu' => now()->addDays(5)->format('Y-m-d H:i')]))
            ->assertRedirect(route('petugas.jadwal.show', $schedule));

        $this->assertSame('menunggu', $schedule->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $report->user_id, 'judul' => 'Jadwal pendampingan diubah']);
    }

    public function test_cancelled_schedule_cannot_be_confirmed_or_changed(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $schedule = Schedule::create($this->payload() + ['report_id' => $report->id, 'petugas_id' => $petugas->id]);

        $this->actingAs($petugas)->delete(route('petugas.jadwal.destroy', $schedule))->assertSessionHas('success');
        $this->assertSame('dibatalkan', $schedule->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $report->user_id, 'judul' => 'Jadwal pendampingan dibatalkan']);

        $this->actingAs($report->pelapor)->patch(route('laporan.jadwal.konfirmasi', $schedule))->assertSessionHas('error');
        $this->actingAs($petugas)->put(route('petugas.jadwal.update', $schedule), $this->payload())->assertSessionHas('error');
        $this->assertSame('dibatalkan', $schedule->fresh()->status);
    }

    public function test_access_is_limited_by_role_and_assignment(): void
    {
        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $report->assignTo($assigned);
        $schedule = Schedule::create($this->payload() + ['report_id' => $report->id, 'petugas_id' => $assigned->id]);

        $this->actingAs($other)->get(route('petugas.jadwal.show', $schedule))->assertNotFound();
        $this->actingAs($other)->post(route('petugas.jadwal.store', $report), $this->payload())->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get(route('petugas.jadwal.show', $schedule))->assertForbidden();
        $this->actingAs($report->pelapor)->post(route('petugas.jadwal.store', $report), $this->payload())->assertForbidden();
        $this->actingAs($assigned)->get(route('petugas.jadwal.show', $schedule))->assertOk()->assertSee('Ruang Satgas PPKPT');
    }
}
