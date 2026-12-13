<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-005 (Dusk): Pengecekan paginasi riwayat progres.
 * Riwayat berisi 12 laporan dibagi 10 per halaman; halaman di luar rentang tidak error.
 * [Acceptance Criteria] AC-30.2 (BR-30-07, BR-30-12).
 *
 * makeAgreementWithManyReports(12) membuat persentase naik bertahap 5, 10, ..., 60 (terbaru = 60%).
 * Halaman 1 (terbaru dulu): 60, 55, ..., 15 (10 laporan). Halaman 2: 10, 5 (2 laporan).
 */
class TC_PBI30_005_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_005_riwayat_12_laporan_dipaginasi(): void
    {
        $agreement = $this->makeAgreementWithManyReports(12);
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser = $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertSeeIn('@riwayat-progres', '12 pembaruan')
                ->assertSeeIn('@pager-riwayat-progres', 'Halaman 1 dari 2')
                ->assertMissing('@riwayat-sebelumnya')
                ->assertVisible('@riwayat-berikutnya');

            $halaman1 = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertCount(10, $halaman1);
            $this->assertSame('Progres 60%', $halaman1[0]);
            $this->assertSame('Progres 15%', $halaman1[9]);
            $browser->screenshot('TC_PBI30_005_halaman_1');

            $browser->waitForReload(fn (Browser $b) => $b->click('@riwayat-berikutnya'), 20)
                ->assertSeeIn('@pager-riwayat-progres', 'Halaman 2 dari 2')
                ->assertVisible('@riwayat-sebelumnya')
                ->assertMissing('@riwayat-berikutnya');

            $halaman2 = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 10%', 'Progres 5%'], $halaman2);
            $browser->screenshot('TC_PBI30_005_halaman_2');

            // Halaman di luar rentang: tidak error, tampil keadaan kosong dengan tautan ke halaman pertama.
            $browser->visit(route('umkm.kesepakatan.show', $agreement).'?progres_page=99')
                ->waitFor('@riwayat-progres')
                ->assertSeeIn('@riwayat-progres', 'Tidak ada laporan pada halaman ini.')
                ->assertVisible('@riwayat-ke-halaman-pertama')
                ->screenshot('TC_PBI30_005_halaman_di_luar_rentang');
        });
    }
}
