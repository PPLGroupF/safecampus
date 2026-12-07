<?php

namespace Tests\Feature\Petugas;

use App\Models\InternalNote;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InternalNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_can_add_note_stored_encrypted_with_audit(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();

        $this->actingAs($petugas)->post(route('petugas.catatan.store', $report), ['isi' => 'Korban butuh pendampingan psikolog.'])
            ->assertSessionHas('success');

        $note = InternalNote::sole();
        $this->assertSame('Korban butuh pendampingan psikolog.', $note->isi);
        $this->assertStringNotContainsString('psikolog', DB::table('internal_notes')->value('isi'));
        $this->assertDatabaseHas('audit_logs', ['modul' => 'catatan_internal', 'aksi' => 'Menambah catatan internal', 'kode_tiket' => $report->kode_tiket]);
        $this->assertDatabaseMissing('audit_logs', ['aksi' => 'Korban butuh pendampingan psikolog.']);

        $this->actingAs($petugas)->get(route('petugas.laporan.show', $report))
            ->assertSee('Korban butuh pendampingan psikolog.')
            ->assertSee('Catatan internal tidak terlihat oleh pelapor dan admin');
    }

    public function test_index_shows_all_notes_while_report_page_shows_latest_five(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        foreach (range(1, 7) as $i) {
            InternalNote::create(['report_id' => $report->id, 'user_id' => $petugas->id, 'isi' => "Catatan nomor $i", 'created_at' => now()->addMinutes($i)]);
        }

        $this->actingAs($petugas)->get(route('petugas.laporan.show', $report))
            ->assertSee('Catatan nomor 7')->assertDontSee('Catatan nomor 1')->assertSee('Lihat semua catatan (7)');
        $this->actingAs($petugas)->get(route('petugas.catatan.index', $report))->assertOk()
            ->assertSee('Catatan nomor 7')->assertSee('Catatan nomor 1');
    }

    public function test_note_validation(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();

        $this->actingAs($petugas)->post(route('petugas.catatan.store', $report), ['isi' => ''])->assertSessionHasErrors('isi');
        $this->assertSame(0, InternalNote::count());
    }

    public function test_only_author_can_update_or_delete(): void
    {
        $author = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $note = InternalNote::create(['report_id' => $report->id, 'user_id' => $author->id, 'isi' => 'Catatan awal']);

        $this->actingAs($other)->put(route('petugas.catatan.update', $note), ['isi' => 'Diubah orang lain'])->assertForbidden();
        $this->actingAs($other)->delete(route('petugas.catatan.destroy', $note))->assertForbidden();

        $this->actingAs($author)->put(route('petugas.catatan.update', $note), ['isi' => 'Catatan diperbarui'])->assertSessionHas('success');
        $this->assertSame('Catatan diperbarui', $note->fresh()->isi);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Mengubah catatan internal', 'kode_tiket' => $report->kode_tiket]);

        $this->actingAs($author)->delete(route('petugas.catatan.destroy', $note))->assertSessionHas('success');
        $this->assertModelMissing($note);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Menghapus catatan internal', 'kode_tiket' => $report->kode_tiket]);
    }

    public function test_reporter_and_admin_cannot_access_notes(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $note = InternalNote::create(['report_id' => $report->id, 'user_id' => $petugas->id, 'isi' => 'Rahasia Satgas']);

        foreach ([$report->pelapor, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('petugas.catatan.index', $report))->assertForbidden();
            $this->actingAs($user)->post(route('petugas.catatan.store', $report), ['isi' => 'Coba tulis'])->assertForbidden();
            $this->actingAs($user)->put(route('petugas.catatan.update', $note), ['isi' => 'Coba ubah'])->assertForbidden();
            $this->actingAs($user)->delete(route('petugas.catatan.destroy', $note))->assertForbidden();
        }

        $this->actingAs($report->pelapor)->get(route('laporan.show', $report))->assertOk()->assertDontSee('Rahasia Satgas');
        $this->assertSame('Rahasia Satgas', $note->fresh()->isi);
    }

    public function test_officer_not_assigned_cannot_add_note(): void
    {
        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $report->assignTo($assigned);

        $this->actingAs($other)->post(route('petugas.catatan.store', $report), ['isi' => 'Tidak berhak'])->assertNotFound();
        $this->actingAs($other)->get(route('petugas.catatan.index', $report))->assertNotFound();
        $this->actingAs($assigned)->post(route('petugas.catatan.store', $report), ['isi' => 'Penanggung jawab'])->assertSessionHas('success');
    }
}
