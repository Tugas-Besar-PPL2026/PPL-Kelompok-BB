<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-002 (Dusk): Pengecekan pelaporan progres berikutnya berhasil.
 * Kandidat mengirim laporan progres berikutnya (45% -> 70%) dan riwayat bertambah tanpa mengubah entri lama.
 */
class TC_PBI29_002_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_002_laporan_progres_berikutnya_berhasil(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);
        $note = 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.';

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $note) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement)
                ->assertSee('Sebelumnya 45%');

            $this->kirimProgres($browser, 70, $note)
                ->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->assertSee('Sebelumnya 70%')
                ->screenshot('TC_PBI29_002_laporan_berikutnya');

            $urutan = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 70%', 'Progres 45%', 'Progres 20%'], $urutan);
        });

        $this->assertDatabaseCount('progress_updates', 3);
    }
}
