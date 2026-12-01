<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Report;
use App\Models\ReportFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('bukti');
    }

    private function upload(Report $report, UploadedFile $file)
    {
        return $this->actingAs($report->pelapor)->post(route('bukti.store', $report), ['file' => $file]);
    }

    public function test_reporter_uploads_image_and_pdf_to_private_storage(): void
    {
        $report = Report::factory()->create();

        $this->upload($report, UploadedFile::fake()->image('foto-kejadian.jpg'))->assertSessionHas('success');
        $this->upload($report, UploadedFile::fake()->create('surat.pdf', 200, 'application/pdf'))->assertSessionHas('success');

        $this->assertSame(2, ReportFile::count());
        $file = ReportFile::first();
        Storage::disk('bukti')->assertExists($file->path);
        $this->assertStringStartsWith($report->id.'/', $file->path);
        $this->assertSame('foto-kejadian.jpg', $file->nama_file);
        $this->assertDatabaseHas('audit_logs', ['modul' => 'bukti', 'aksi' => 'Mengunggah bukti laporan', 'user_id' => null, 'kode_tiket' => $report->kode_tiket]);
    }

    public function test_invalid_type_and_size_are_rejected(): void
    {
        $report = Report::factory()->create();

        $this->upload($report, UploadedFile::fake()->create('virus.exe', 10))->assertSessionHasErrors('file');
        $this->upload($report, UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'))->assertSessionHasErrors('file');
        $this->upload($report, UploadedFile::fake()->image('besar.png')->size(6000))->assertSessionHasErrors('file');
        $this->assertSame(0, ReportFile::count());
    }

    public function test_maximum_five_files(): void
    {
        $report = Report::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->upload($report, UploadedFile::fake()->image("foto-$i.png"));
        }

        $this->upload($report, UploadedFile::fake()->image('foto-6.png'))->assertSessionHas('error');
        $this->assertSame(5, ReportFile::count());
    }

    public function test_reporter_can_replace_and_delete_before_verification(): void
    {
        $report = Report::factory()->create();
        $this->upload($report, UploadedFile::fake()->image('lama.png'));
        $file = ReportFile::sole();
        $oldPath = $file->path;

        $this->actingAs($report->pelapor)->put(route('bukti.update', $file), ['file' => UploadedFile::fake()->image('baru.png')])->assertSessionHas('success');
        $file->refresh();
        $this->assertSame('baru.png', $file->nama_file);
        Storage::disk('bukti')->assertMissing($oldPath);
        Storage::disk('bukti')->assertExists($file->path);

        $this->actingAs($report->pelapor)->delete(route('bukti.destroy', $file))->assertSessionHas('success');
        $this->assertModelMissing($file);
        Storage::disk('bukti')->assertMissing($file->path);
    }

    public function test_files_are_locked_after_verification_but_can_be_added_when_info_requested(): void
    {
        $report = Report::factory()->create();
        $this->upload($report, UploadedFile::fake()->image('awal.png'));
        $file = ReportFile::sole();

        $report->update(['status' => 'dalam_verifikasi']);
        $this->actingAs($report->pelapor)->delete(route('bukti.destroy', $file))->assertSessionHas('error');
        $this->actingAs($report->pelapor)->put(route('bukti.update', $file), ['file' => UploadedFile::fake()->image('x.png')])->assertSessionHas('error');
        $this->upload($report, UploadedFile::fake()->image('tambahan.png'))->assertSessionHas('error');
        $this->assertModelExists($file);

        $report->update(['status' => 'perlu_informasi']);
        $this->upload($report, UploadedFile::fake()->image('tambahan.png'))->assertSessionHas('success');
        $this->actingAs($report->pelapor)->delete(route('bukti.destroy', $file))->assertSessionHas('error');
        $this->assertSame(2, ReportFile::count());
    }

    public function test_download_is_limited_to_owner_and_handling_officer(): void
    {
        $report = Report::factory()->create();
        $file = ReportFile::create([
            'report_id' => $report->id, 'uploaded_by' => $report->user_id, 'nama_file' => 'bukti.png',
            'path' => UploadedFile::fake()->image('bukti.png')->store($report->id, 'bukti'), 'mime' => 'image/png', 'ukuran' => 100,
        ]);
        $this->get(route('bukti.show', $file))->assertRedirect(route('login'));

        $assigned = User::factory()->petugas()->create();
        $other = User::factory()->petugas()->create();

        $this->actingAs($report->pelapor)->get(route('bukti.show', $file))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($assigned)->get(route('bukti.show', $file))->assertOk();

        $report->assignTo($assigned);
        $this->actingAs($other)->get(route('bukti.show', $file))->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get(route('bukti.show', $file))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('bukti.show', $file))->assertNotFound();
    }

    public function test_other_users_cannot_upload_or_modify(): void
    {
        $report = Report::factory()->create();
        $this->upload($report, UploadedFile::fake()->image('bukti.png'));
        $file = ReportFile::sole();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post(route('bukti.store', $report), ['file' => UploadedFile::fake()->image('x.png')])->assertNotFound();
        $this->actingAs($stranger)->delete(route('bukti.destroy', $file))->assertNotFound();
        $this->actingAs(User::factory()->petugas()->create())->delete(route('bukti.destroy', $file))->assertForbidden();
        $this->assertModelExists($file);
    }
}
