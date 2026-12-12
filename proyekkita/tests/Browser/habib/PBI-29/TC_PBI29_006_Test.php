<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-006: Pengecekan aturan persentase tidak boleh menurun.
 * Persentase 44% (lebih kecil dari progres terakhir 45%) ditolak; 45% (sama) diterima.
 */
class TC_PBI29_006_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_006_persentase_turun_ditolak_sama_diterima(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 44, 'note' => 'Uji persentase di bawah progres sebelumnya.',
            ])
            ->assertSessionHas('error', 'Persentase tidak boleh lebih kecil dari progres sebelumnya (45%).');
        $this->assertDatabaseMissing('progress_updates', ['percentage' => 44]);

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 45, 'note' => 'Merapikan tata letak katalog tanpa perubahan persentase.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        $this->assertDatabaseCount('progress_updates', 3);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('3 pembaruan')
            ->assertSee('Sebelumnya 45%');
    }
}

