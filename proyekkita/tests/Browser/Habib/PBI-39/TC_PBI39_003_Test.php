<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-003 (Dusk): Pengecekan ringkasan pengalaman.
 * Ringkasan menampilkan jumlah proyek selesai dan rata-rata penilaian hanya dari proyek yang dinilai
 * (3 kesepakatan Selesai: dinilai 5, dinilai 4, belum dinilai -> rata-rata 4,5 dari 2 penilaian, bukan 0).
 * [Acceptance Criteria] AC-39.2 (BR-39-07, BR-39-08).
 */
class TC_PBI39_003_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_003_rata_rata_hanya_dari_yang_dinilai(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();

        $a = $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Dinilai 5', '2026-01-01 09:00:00', '2026-02-01');
        $this->rateByUmkm($a, $umkm, $candidate, 5);

        $b = $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Dinilai 4', '2026-02-01 09:00:00', '2026-03-01');
        $this->rateByUmkm($b, $umkm, $candidate, 4);

        $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Belum Dinilai', '2026-03-01 09:00:00', '2026-04-01');

        $this->browse(function (Browser $browser) use ($candidate) {
            $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSeeIn('@nilai-proyek-selesai', '3')
                ->assertSeeIn('@nilai-rata-rata', '4,5')
                ->assertSee('Belum dinilai.')
                ->screenshot('TC_PBI39_003_ringkasan_rata_rata');
        });
    }
}
