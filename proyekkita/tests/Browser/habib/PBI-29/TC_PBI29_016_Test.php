<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-016 (Dusk): Pengecekan keadaan kosong (belum ada laporan progres).
 * Kesepakatan Aktif tanpa riwayat menampilkan keadaan kosong yang jelas dan form tetap dapat dipakai.
 */
class TC_PBI29_016_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_016_keadaan_kosong_sebelum_ada_laporan(): void
    {
        $agreement = $this->makeAgreement();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement)
                ->assertSeeIn('@riwayat-progres', '0 pembaruan')
                ->assertSeeIn('@riwayat-kosong', 'Belum ada pembaruan progres.')
                ->assertSee('Belum ada laporan sebelumnya.')
                ->assertVisible('@form-progres')
                ->assertSee('Kirim Pembaruan Progres')
                ->screenshot('TC_PBI29_016_keadaan_kosong');
        });
    }
}
