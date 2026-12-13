<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-006 (Dusk): Pengecekan paginasi riwayat.
 * Riwayat 12 proyek selesai dibagi 10 per halaman; halaman di luar rentang tidak error.
 * [Acceptance Criteria] AC-39.4 (BR-39-06, BR-39-12).
 */
class TC_PBI39_006_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_006_riwayat_12_proyek_dipaginasi(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeCompletedAgreement(
                $candidate, $umkm, "Proyek ke-{$i}",
                sprintf('2026-%02d-01 09:00:00', $i), sprintf('2026-%02d-20', $i),
            );
        }

        $this->browse(function (Browser $browser) use ($candidate) {
            $browser = $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSeeIn('@pager-riwayat', 'Halaman 1 dari 2')
                ->assertMissing('@riwayat-sebelumnya')
                ->assertVisible('@riwayat-berikutnya')
                ->screenshot('TC_PBI39_006_halaman_1');

            $judulHalaman1 = $browser->driver->executeScript(
                "return [...document.querySelectorAll('article[dusk^=\"pengalaman-\"] h3')].map(e => e.textContent.trim());"
            );
            $this->assertCount(10, $judulHalaman1);
            $this->assertSame('Proyek ke-12', $judulHalaman1[0]);
            $this->assertSame('Proyek ke-3', $judulHalaman1[9]);

            $browser->waitForReload(fn (Browser $b) => $b->click('@riwayat-berikutnya'), 20)
                ->assertSeeIn('@pager-riwayat', 'Halaman 2 dari 2')
                ->assertVisible('@riwayat-sebelumnya')
                ->assertMissing('@riwayat-berikutnya')
                ->screenshot('TC_PBI39_006_halaman_2');

            $judulHalaman2 = $browser->driver->executeScript(
                "return [...document.querySelectorAll('article[dusk^=\"pengalaman-\"] h3')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Proyek ke-2', 'Proyek ke-1'], $judulHalaman2);

            $browser->visit(route('kandidat.riwayat.index', ['page' => 99]))
                ->waitFor('@riwayat-halaman-kosong')
                ->assertSeeIn('@riwayat-halaman-kosong', 'Tidak ada proyek pada halaman ini')
                ->assertVisible('@riwayat-ke-halaman-pertama')
                ->screenshot('TC_PBI39_006_halaman_di_luar_rentang');
        });
    }
}
