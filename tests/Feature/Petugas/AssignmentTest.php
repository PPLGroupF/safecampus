<?php

namespace Tests\Feature\Petugas;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_can_assign_report_and_history_is_recorded(): void
    {
        $petugas = User::factory()->petugas()->create();
        $dewi = User::factory()->petugas()->create(['nama' => 'Dewi Dummy']);
        $report = Report::factory()->status('dalam_verifikasi')->create();

        $this->actingAs($petugas)->post(route('petugas.laporan.assign', $report), ['petugas_id' => $dewi->id])
            ->assertRedirect(route('petugas.antrean'))
            ->assertSessionHas('success');

        $this->assertSame($dewi->id, $report->fresh()->petugas_id);
        $this->assertDatabaseHas('report_assignments', ['report_id' => $report->id, 'petugas_id' => $dewi->id, 'ditugaskan_oleh' => $petugas->id, 'aktif' => true]);
        $this->assertDatabaseHas('audit_logs', ['modul' => 'penugasan', 'kode_tiket' => $report->kode_tiket, 'aksi' => 'Menugaskan laporan ke Dewi Dummy']);
        $this->assertDatabaseHas('notifications', ['user_id' => $dewi->id, 'judul' => 'Penugasan laporan baru']);
    }

    public function test_officer_assigning_self_stays_on_report_page(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_verifikasi')->create();

        $this->actingAs($petugas)->post(route('petugas.laporan.assign', $report), ['petugas_id' => $petugas->id])
            ->assertRedirect(route('petugas.laporan.show', $report));
        $this->assertDatabaseMissing('notifications', ['user_id' => $petugas->id]);
    }

    public function test_assigned_report_is_only_visible_to_assigned_officer(): void
    {
        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_verifikasi')->create();
        $report->assignTo($assigned);

        $this->actingAs($other)->get(route('petugas.laporan.show', $report))->assertNotFound();
        $this->actingAs($other)->get(route('petugas.antrean'))->assertDontSee($report->kode_tiket);
        $this->actingAs($assigned)->get(route('petugas.laporan.show', $report))->assertOk()->assertSee('Riwayat penugasan');
        $this->actingAs($assigned)->get(route('petugas.antrean'))->assertSee($report->kode_tiket);
    }

    public function test_unassigned_report_stays_visible_to_all_officers(): void
    {
        $report = Report::factory()->create();

        foreach (User::factory()->petugas()->count(2)->create() as $petugas) {
            $this->actingAs($petugas)->get(route('petugas.antrean'))->assertSee($report->kode_tiket);
        }
    }

    public function test_reassign_requires_reason_and_keeps_history(): void
    {
        $first = User::factory()->petugas()->create();
        $second = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $report->assignTo($first);

        $this->actingAs($first)->patch(route('petugas.laporan.reassign', $report), ['petugas_id' => $second->id])
            ->assertSessionHasErrors('alasan');
        $this->actingAs($first)->patch(route('petugas.laporan.reassign', $report), ['petugas_id' => $first->id, 'alasan' => 'Sama'])
            ->assertSessionHasErrors('petugas_id');

        $this->actingAs($first)->patch(route('petugas.laporan.reassign', $report), ['petugas_id' => $second->id, 'alasan' => 'Beban kerja dibagi.'])
            ->assertSessionHasNoErrors();

        $report->refresh();
        $this->assertSame($second->id, $report->petugas_id);
        $this->assertSame(2, $report->assignments()->count());
        $this->assertSame(1, $report->assignments()->where('aktif', true)->count());
        $this->assertSame('Beban kerja dibagi.', $report->assignments()->first()->alasan);
        $this->actingAs($first)->get(route('petugas.laporan.show', $report))->assertNotFound();
    }

    public function test_officer_revokes_assignment_and_report_returns_to_shared_queue(): void
    {
        $first = User::factory()->petugas()->create(['nama' => 'Petugas Lama']);
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $report->assignTo($first);

        $this->actingAs($first)->delete(route('petugas.laporan.unassign', $report))->assertSessionHas('success');

        $report->refresh();
        $this->assertNull($report->petugas_id);
        $this->assertSame(0, $report->assignments()->where('aktif', true)->count());
        $this->assertNotNull($report->assignments()->first()->dicabut_at);
        $this->assertDatabaseHas('audit_logs', ['modul' => 'penugasan', 'aksi' => 'Mencabut penugasan laporan dari Petugas Lama']);
        $this->actingAs($other)->get(route('petugas.laporan.show', $report))->assertOk()->assertSee('Dicabut');
    }

    public function test_invalid_assignments_are_rejected(): void
    {
        $petugas = User::factory()->petugas()->create();
        $inactive = User::factory()->petugas()->create(['is_active' => false]);
        $mahasiswa = User::factory()->create();
        $open = Report::factory()->status('dalam_verifikasi')->create();
        $closed = Report::factory()->status('selesai')->create();

        $this->actingAs($petugas)->post(route('petugas.laporan.assign', $open), ['petugas_id' => $inactive->id])->assertSessionHasErrors('petugas_id');
        $this->actingAs($petugas)->post(route('petugas.laporan.assign', $open), ['petugas_id' => $mahasiswa->id])->assertSessionHasErrors('petugas_id');
        $this->actingAs($petugas)->post(route('petugas.laporan.assign', $closed), ['petugas_id' => $petugas->id])->assertSessionHasErrors('petugas_id');

        $this->assertNull($open->fresh()->petugas_id);
        $this->assertNull($closed->fresh()->petugas_id);
    }

    public function test_only_officers_can_assign(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_verifikasi')->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('petugas.laporan.assign', $report), ['petugas_id' => $petugas->id])->assertForbidden();
        $this->actingAs($report->pelapor)->post(route('petugas.laporan.assign', $report), ['petugas_id' => $petugas->id])->assertForbidden();
        $this->assertNull($report->fresh()->petugas_id);
    }
}
