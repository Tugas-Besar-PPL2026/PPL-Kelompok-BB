<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-004 (Dusk): Pengecekan ringkasan tanpa penilaian.
 * Rata-rata penilaian tampil "-" (bukan 0) bila belum ada penilaian sama sekali.
 * [Acceptance Criteria] AC-39.2 (BR-39-07, BR-39-08).
 */
class TC_PBI39_004_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_004_rata_rata_strip_bila_belum_dinilai(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();
        $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Belum Dinilai', '2026-01-01 09:00:00', '2026-02-01');

        $this->browse(function (Browser $browser) use ($candidate) {
            $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSeeIn('@nilai-proyek-selesai', '1')
                ->assertSeeIn('@nilai-rata-rata', '-')
                ->assertSee('Belum dinilai.')
                ->screenshot('TC_PBI39_004_rata_rata_strip');
        });
    }
}
