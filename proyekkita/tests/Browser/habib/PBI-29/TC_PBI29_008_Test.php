<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-008 (Dusk): Pengecekan batas panjang catatan progres.
 * Batas atas catatan: 2000 karakter diterima, 2001 karakter ditolak.
 *
 * Catatan diisi lewat skrip (bukan mengetik satu per satu) karena 2000+ karakter; pengiriman tetap
 * lewat klik tombol sungguhan "Kirim Pembaruan Progres".
 */
class TC_PBI29_008_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_008_batas_panjang_catatan_2000_dan_2001(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);
        $catatan2000 = str_repeat('a', 2000);
        $catatan2001 = str_repeat('a', 2001);

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $catatan2000, $catatan2001) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $browser->type('@input-persentase', '50');
            $this->isiCatatanLewatSkrip($browser, $catatan2000);
            $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-progres'), 20)
                ->assertMissing('@error-catatan')
                ->assertSee('Pembaruan progres berhasil dikirim.');

            $browser->type('@input-persentase', '60');
            $this->isiCatatanLewatSkrip($browser, $catatan2001);
            $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-progres'), 20)
                ->assertSeeIn('@error-catatan', 'Catatan progres maksimal 2000 karakter.')
                ->screenshot('TC_PBI29_008_batas_panjang_catatan');
        });

        $this->assertDatabaseHas('progress_updates', ['percentage' => 50, 'note' => $catatan2000]);
        $this->assertDatabaseCount('progress_updates', 3);
    }
}
