<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-007 (Dusk): Pengecekan isolasi data antar kandidat.
 * Kandidat hanya melihat proyek miliknya sendiri: kandidat A (1 proyek selesai) dan
 * kandidat B (2 proyek selesai) dipakai pada sesi browser terpisah.
 * [Acceptance Criteria] AC-39.5 (BR-39-02).
 */
class TC_PBI39_007_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_007_kandidat_hanya_lihat_proyek_sendiri(): void
    {
        $umkm = $this->makeUmkm();
        $kandidatA = $this->makeCandidate('Kandidat A');
        $kandidatB = $this->makeCandidate('Kandidat B');

        $this->makeCompletedAgreement($kandidatA, $umkm, 'Proyek Milik A', '2026-01-01 09:00:00', '2026-02-01');
        $this->makeCompletedAgreement($kandidatB, $umkm, 'Proyek Milik B Pertama', '2026-01-01 09:00:00', '2026-02-01');
        $this->makeCompletedAgreement($kandidatB, $umkm, 'Proyek Milik B Kedua', '2026-02-01 09:00:00', '2026-03-01');

        $this->browse(function (Browser $browser) use ($kandidatA) {
            $this->bukaRiwayatViaMenu($browser, $kandidatA)
                ->assertSeeIn('@nilai-proyek-selesai', '1')
                ->assertSee('Proyek Milik A')
                ->assertDontSee('Proyek Milik B Pertama')
                ->assertDontSee('Proyek Milik B Kedua')
                ->screenshot('TC_PBI39_007_kandidat_a');
        });

        $this->browse(function (Browser $browser) use ($kandidatB) {
            $this->bukaRiwayatViaMenu($browser, $kandidatB)
                ->assertSeeIn('@nilai-proyek-selesai', '2')
                ->assertSee('Proyek Milik B Pertama')
                ->assertSee('Proyek Milik B Kedua')
                ->assertDontSee('Proyek Milik A')
                ->screenshot('TC_PBI39_007_kandidat_b');
        });
    }
}
