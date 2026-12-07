<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Report;
use App\Models\Response;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_sends_response_encrypted_and_officers_are_notified(): void
    {
        $petugas = User::factory()->petugas()->count(2)->create();
        $report = Report::factory()->status('perlu_informasi')->create();

        $this->actingAs($report->pelapor)->post(route('tanggapan.store', $report), ['pesan' => 'Kejadiannya hari Senin pukul 10.'])
            ->assertSessionHas('success');

        $this->assertSame('Kejadiannya hari Senin pukul 10.', Response::sole()->pesan);
        $this->assertStringNotContainsString('Senin', DB::table('responses')->value('pesan'));
        $this->assertSame(2, DB::table('notifications')->where('judul', 'Tanggapan baru dari pelapor')->count());
        $this->assertDatabaseHas('audit_logs', ['modul' => 'tanggapan', 'aksi' => 'Mengirim tanggapan', 'user_id' => null, 'kode_tiket' => $report->kode_tiket]);
    }

    public function test_only_assigned_officer_is_notified_when_report_is_assigned(): void
    {
        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $report->assignTo($assigned);

        $this->actingAs($report->pelapor)->post(route('tanggapan.store', $report), ['pesan' => 'Ada informasi tambahan.']);

        $this->assertDatabaseHas('notifications', ['user_id' => $assigned->id, 'judul' => 'Tanggapan baru dari pelapor']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $other->id]);
    }

    public function test_responses_only_allowed_in_open_statuses(): void
    {
        foreach (['diajukan', 'ditolak', 'selesai', 'dibatalkan'] as $status) {
            $report = Report::factory()->status($status)->create();
            $this->actingAs($report->pelapor)->post(route('tanggapan.store', $report), ['pesan' => 'Tanggapan percobaan.'])->assertSessionHas('error');
        }

        $report = Report::factory()->status('dalam_verifikasi')->create();
        $this->actingAs($report->pelapor)->post(route('tanggapan.store', $report), ['pesan' => 'abc'])->assertSessionHasErrors('pesan');
        $this->assertSame(0, Response::count());
    }

    public function test_reporter_can_edit_and_delete_until_officer_changes_status(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('perlu_informasi')->create();
        $first = Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Tanggapan pertama.']);
        $second = Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Tanggapan kedua.']);

        $this->actingAs($report->pelapor)->put(route('tanggapan.update', $first), ['pesan' => 'Tanggapan pertama diperbaiki.'])->assertSessionHas('success');
        $this->assertSame('Tanggapan pertama diperbaiki.', $first->fresh()->pesan);
        $this->actingAs($report->pelapor)->delete(route('tanggapan.destroy', $second))->assertSessionHas('success');
        $this->assertModelMissing($second);

        // Petugas mengubah status setelah tanggapan dikirim: tanggapan dianggap sudah dibaca.
        $this->travel(1)->minutes();
        $report->changeStatus('dalam_verifikasi', $petugas, 'Informasi diterima.');
        $this->assertTrue($first->fresh()->isRead());

        $this->actingAs($report->pelapor)->put(route('tanggapan.update', $first), ['pesan' => 'Coba ubah setelah dibaca.'])->assertSessionHas('error');
        $this->actingAs($report->pelapor)->delete(route('tanggapan.destroy', $first))->assertSessionHas('error');
        $this->assertSame('Tanggapan pertama diperbaiki.', $first->fresh()->pesan);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Mencoba mengubah tanggapan yang sudah dibaca', 'status' => 'gagal', 'user_id' => null]);
        $this->actingAs($report->pelapor)->get(route('laporan.show', $report))->assertSee('Sudah dibaca petugas');
    }

    public function test_reply_from_officer_also_locks_response(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $response = Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Butuh pendampingan.']);
        $this->assertFalse($response->isRead());

        Response::create(['report_id' => $report->id, 'user_id' => $petugas->id, 'parent_id' => $response->id, 'pesan' => 'Baik, kami jadwalkan.']);

        $this->assertTrue($response->fresh()->isRead());
        $this->actingAs($report->pelapor)->delete(route('tanggapan.destroy', $response))->assertSessionHas('error');
        $this->assertModelExists($response);
    }

    public function test_status_change_before_response_does_not_lock_it(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_verifikasi')->create();
        $report->changeStatus('perlu_informasi', $petugas, 'Mohon info.');
        $this->travel(1)->minutes();
        $response = Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Ini informasinya.']);

        $this->assertFalse($response->isRead());
        $this->actingAs($report->pelapor)->put(route('tanggapan.update', $response), ['pesan' => 'Ini informasinya, lengkap.'])->assertSessionHas('success');
    }

    public function test_index_shows_all_responses_while_report_page_shows_latest_three(): void
    {
        $report = Report::factory()->status('dalam_penanganan')->create();
        foreach (range(1, 5) as $i) {
            Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => "Tanggapan nomor $i", 'created_at' => now()->addMinutes($i)]);
        }

        $this->actingAs($report->pelapor)->get(route('laporan.show', $report))
            ->assertSee('Tanggapan nomor 5')->assertDontSee('Tanggapan nomor 1')->assertSee('Lihat semua tanggapan (5)');
        $this->actingAs($report->pelapor)->get(route('tanggapan.index', $report))->assertOk()
            ->assertSee('Tanggapan nomor 1')->assertSee('Tanggapan nomor 5');
        $this->actingAs(User::factory()->create())->get(route('tanggapan.index', $report))->assertNotFound();
    }

    public function test_other_users_cannot_touch_responses(): void
    {
        $report = Report::factory()->status('dalam_penanganan')->create();
        $response = Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Milik pelapor.']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post(route('tanggapan.store', $report), ['pesan' => 'Bukan laporan saya.'])->assertNotFound();
        $this->actingAs($stranger)->put(route('tanggapan.update', $response), ['pesan' => 'Ubah punya orang.'])->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->delete(route('tanggapan.destroy', $response))->assertForbidden();
        $this->assertModelExists($response);
    }
}
