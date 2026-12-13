<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-010 (Dusk): Pengecekan keamanan tampilan.
 * Judul proyek dan komentar penilaian berisi skrip tampil sebagai teks mentah, tidak dieksekusi.
 * [Acceptance Criteria] AC-39.7 (BR-39-10).
 */
class TC_PBI39_010_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_010_judul_dan_komentar_di_escape(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();
        $agreement = $this->makeCompletedAgreement($candidate, $umkm, '<script>alert(1)</script>', '2026-01-01 09:00:00', '2026-02-01');
        $this->rateByUmkm($agreement, $umkm, $candidate, 4, '<script>alert(2)</script>');

        $this->browse(function (Browser $browser) use ($candidate) {
            $browser = $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSee('<script>alert(1)</script>')
                ->assertSee('<script>alert(2)</script>')
                ->screenshot('TC_PBI39_010_teks_mentah');

            $html = $browser->driver->executeScript(
                "return document.querySelector('main.main').innerHTML.includes('<script>alert');"
            );
            $this->assertFalse($html);
        });
    }
}
