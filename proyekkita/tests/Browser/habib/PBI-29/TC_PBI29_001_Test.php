<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-001: Pengecekan pelaporan progres pertama berhasil.
 * Kandidat mengirim laporan progres pertama (20%) dengan catatan valid pada kesepakatan Aktif.
 */
class TC_PBI29_001_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_001_laporan_progres_pertama_berhasil(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();

        $response = $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 20,
                'note' => 'Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.',
            ]);

        $response->assertRedirect(route('kandidat.kesepakatan.show', $agreement));
        $response->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');
        $this->assertDatabaseCount('progress_updates', 1);
        $this->assertDatabaseHas('progress_updates', [
            'agreement_id' => $agreement->id,
            'percentage' => 20,
            'note' => 'Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.',
        ]);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('1 pembaruan')
            ->assertSee('Progres 20%')
            ->assertSee('Sebelumnya 20%')
            ->assertSee('Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.');
    }
}

