<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-22 (SAF-498): Kebijakan Privasi dan persetujuan wajib saat mengirim laporan.
 */
class PrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'kronologi' => 'Data dummy: kejadian terjadi di kantin kampus pada siang hari dan disaksikan teman.',
            'terlapor_peran' => 'mahasiswa',
            'mode_identitas' => 'teridentifikasi',
        ], $overrides);
    }

    public function test_privacy_page_is_readable_by_every_role(): void
    {
        foreach ([User::factory()->create(), User::factory()->petugas()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('kebijakan-privasi'))
                ->assertOk()
                ->assertSee('Berapa lama data disimpan')
                ->assertSee('5 tahun sejak kasus ditutup')
                ->assertSee('1 tahun sejak dibatalkan');
        }
    }

    public function test_guest_must_login_to_read_privacy_page(): void
    {
        $this->get(route('kebijakan-privasi'))->assertRedirect(route('login'));
    }

    public function test_report_without_consent_is_rejected(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('laporan.store'), $this->payload())
            ->assertSessionHasErrors(['persetujuan_privasi' => 'Anda harus menyetujui Kebijakan Privasi sebelum mengirim laporan.']);

        $this->assertSame(0, Report::count());
    }

    public function test_report_with_consent_records_consent_time(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('laporan.store'), $this->payload(['persetujuan_privasi' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNotNull(Report::first()->persetujuan_privasi_at);
    }

    public function test_editing_report_does_not_ask_for_consent_again(): void
    {
        $student = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $student->id]);

        $this->actingAs($student)->get(route('laporan.edit', $report))
            ->assertOk()
            ->assertDontSee('dusk="persetujuan-privasi"', false);

        $this->actingAs($student)->put(route('laporan.update', $report), $this->payload(['category_id' => $report->category_id]))
            ->assertSessionHasNoErrors();
    }

    public function test_create_form_and_guide_link_to_privacy_page(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('laporan.create'))
            ->assertSee('dusk="persetujuan-privasi"', false)
            ->assertSee(route('kebijakan-privasi'));

        $this->actingAs($student)->get(route('panduan'))
            ->assertSee('dusk="privacy-link"', false)
            ->assertSee(route('kebijakan-privasi'));
    }
}
