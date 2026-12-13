<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-006 (Dusk): Pengecekan aturan persentase tidak boleh menurun.
 * Persentase 44% (lebih kecil dari progres terakhir 45%) ditolak; 45% (sama) diterima.
 */
class TC_PBI29_006_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_006_persentase_turun_ditolak_sama_diterima(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $this->kirimProgres($browser, 44, 'Uji persentase di bawah progres sebelumnya.')
                ->assertSee('Persentase tidak boleh lebih kecil dari progres sebelumnya (45%).');

            $this->kirimProgres($browser, 45, 'Merapikan tata letak katalog tanpa perubahan persentase.')
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->assertSee('Sebelumnya 45%')
                ->screenshot('TC_PBI29_006_turun_ditolak_sama_diterima');
        });

        $this->assertDatabaseMissing('progress_updates', ['percentage' => 44]);
        $this->assertDatabaseCount('progress_updates', 3);
    }
}
