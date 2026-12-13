<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-004 (Dusk): Pengecekan batas nilai persentase di luar rentang.
 * Persentase di bawah minimum (-1) dan di atas maksimum (101) ditolak.
 */
class TC_PBI29_004_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_004_persentase_di_luar_rentang_ditolak(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);
        $message = 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.';

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $message) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $this->kirimProgres($browser, -1, 'Uji batas bawah persentase.')
                ->assertSeeIn('@error-persentase', $message);

            $this->kirimProgres($browser, 101, 'Uji batas atas persentase.')
                ->assertSeeIn('@error-persentase', $message)
                ->screenshot('TC_PBI29_004_di_luar_rentang');
        });

        $this->assertDatabaseCount('progress_updates', 2);
    }
}
