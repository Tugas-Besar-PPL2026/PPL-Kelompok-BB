<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-003: Pengecekan batas nilai persentase yang valid.
 * Batas persentase valid: 0% diterima sebagai laporan pertama, 100% diterima; status kesepakatan tidak berubah.
 */
class TC_PBI29_003_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_003_batas_nilai_persentase_0_dan_100_diterima(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 0,
                'note' => 'Persiapan dimulai: brief dan aset UMKM sudah diterima.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 100,
                'note' => 'Seluruh desain label dan katalog selesai, siap diserahkan.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        $this->assertDatabaseCount('progress_updates', 2);
        $this->assertSame(AgreementStatus::Active, $agreement->fresh()->status);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('2 pembaruan')
            ->assertSeeInOrder(['Progres 100%', 'Progres 0%']);
    }
}

