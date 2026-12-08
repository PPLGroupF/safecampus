<?php

namespace Tests\Feature\Petugas;

use App\Models\Report;
use App\Models\Response;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplyTest extends TestCase
{
    use RefreshDatabase;

    private function responseFor(Report $report): Response
    {
        return Response::create(['report_id' => $report->id, 'user_id' => $report->user_id, 'pesan' => 'Kapan saya bisa konsultasi?']);
    }

    public function test_officer_replies_and_reporter_is_notified(): void
    {
        $petugas = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $response = $this->responseFor($report);

        $this->actingAs($petugas)->post(route('petugas.tanggapan.reply', $response), ['pesan' => 'Silakan datang hari Rabu.'])
            ->assertSessionHas('success');

        $reply = Response::whereNotNull('parent_id')->sole();
        $this->assertSame($response->id, $reply->parent_id);
        $this->assertSame($petugas->id, $reply->user_id);
        $this->assertNotNull($response->fresh()->dibaca_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $report->user_id, 'judul' => 'Balasan dari petugas']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'Membalas tanggapan pelapor', 'user_id' => $petugas->id, 'kode_tiket' => $report->kode_tiket]);

        $this->actingAs($report->pelapor)->get(route('laporan.show', $report))
            ->assertSee('Silakan datang hari Rabu.')->assertSee('Petugas Satgas');
    }

    public function test_reply_validation_and_closed_report(): void
    {
        $petugas = User::factory()->petugas()->create();
        $open = Report::factory()->status('dalam_penanganan')->create();
        $response = $this->responseFor($open);

        $this->actingAs($petugas)->post(route('petugas.tanggapan.reply', $response), ['pesan' => ''])->assertSessionHasErrors('pesan', null, 'reply'.$response->id);

        $open->update(['status' => 'selesai']);
        $this->actingAs($petugas)->post(route('petugas.tanggapan.reply', $response), ['pesan' => 'Balasan terlambat.'])->assertSessionHas('error');
        $this->assertSame(1, Response::count());
    }

    public function test_cannot_reply_to_a_reply_or_unassigned_report(): void
    {
        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();
        $report = Report::factory()->status('dalam_penanganan')->create();
        $response = $this->responseFor($report);
        $reply = Response::create(['report_id' => $report->id, 'user_id' => $assigned->id, 'parent_id' => $response->id, 'pesan' => 'Balasan.']);
        $report->assignTo($assigned);

        $this->actingAs($assigned)->post(route('petugas.tanggapan.reply', $reply), ['pesan' => 'Balas balasan.'])->assertNotFound();
        $this->actingAs($other)->post(route('petugas.tanggapan.reply', $response), ['pesan' => 'Bukan penanggung jawab.'])->assertNotFound();
        $this->actingAs($report->pelapor)->post(route('petugas.tanggapan.reply', $response), ['pesan' => 'Pelapor mencoba.'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('petugas.tanggapan.reply', $response), ['pesan' => 'Admin mencoba.'])->assertForbidden();
        $this->assertSame(2, Response::count());
    }
}
