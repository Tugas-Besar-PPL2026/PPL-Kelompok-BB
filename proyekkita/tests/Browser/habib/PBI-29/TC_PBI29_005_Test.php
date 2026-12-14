<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-005 (Dusk): Pengecekan validasi format persentase.
 * Persentase dikosongkan atau berupa bilangan desimal ditolak.
 */
class TC_PBI29_005_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_005_persentase_kosong_atau_desimal_ditolak(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $this->kirimProgres($browser, '', 'Uji persentase kosong.')
                ->assertSeeIn('@error-persentase', 'Persentase penyelesaian wajib diisi.');

            $this->kirimProgres($browser, '50.5', 'Uji persentase desimal.')
                ->assertSeeIn('@error-persentase', 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.')
                ->screenshot('TC_PBI29_005_kosong_atau_desimal');
        });

        $this->assertDatabaseCount('progress_updates', 2);
    }
}
