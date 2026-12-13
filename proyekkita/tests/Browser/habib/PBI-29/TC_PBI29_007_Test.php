<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-007 (Dusk): Pengecekan validasi catatan progres wajib diisi.
 * Catatan progres dikosongkan atau hanya berisi spasi ditolak dan isian persentase dipertahankan.
 */
class TC_PBI29_007_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_007_catatan_kosong_atau_hanya_spasi_ditolak(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $this->kirimProgres($browser, 60, '')
                ->assertSeeIn('@error-catatan', 'Catatan progres wajib diisi.')
                ->assertInputValue('@input-persentase', '60');

            $this->kirimProgres($browser, 60, '     ')
                ->assertSeeIn('@error-catatan', 'Catatan progres wajib diisi.')
                ->assertInputValue('@input-persentase', '60')
                ->screenshot('TC_PBI29_007_catatan_kosong_atau_spasi');
        });

        $this->assertDatabaseCount('progress_updates', 2);
    }
}
