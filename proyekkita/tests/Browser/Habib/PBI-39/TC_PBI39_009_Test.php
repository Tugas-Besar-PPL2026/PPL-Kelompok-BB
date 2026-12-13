<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-009 (Dusk): Pengecekan halaman bersifat baca saja.
 * Halaman tidak memiliki form/tombol ubah dan menolak metode selain GET.
 * [Acceptance Criteria] AC-39.6 (BR-39-04).
 *
 * Bagian "tidak ada form/tombol" diperiksa di Chrome sungguhan; pemeriksaan method
 * POST/PUT/DELETE adalah pemeriksaan protokol HTTP, bukan sesuatu yang bisa diklik dari UI,
 * sehingga tetap dikirim lewat klien HTTP test (bukan Chrome) pada bagian itu.
 */
class TC_PBI39_009_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_009_halaman_baca_saja(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();
        $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Selesai', '2026-01-01 09:00:00', '2026-02-01');
        $url = route('kandidat.riwayat.index');

        $this->browse(function (Browser $browser) use ($candidate) {
            $browser = $this->bukaRiwayatViaMenu($browser, $candidate)
                ->screenshot('TC_PBI39_009_baca_saja');

            $formsInMain = $browser->driver->executeScript(
                "return document.querySelector('main.main').querySelectorAll('form, button[type=\"submit\"]').length;"
            );
            $this->assertSame(0, $formsInMain);
        });

        $this->actingAs($candidate)->post($url)->assertStatus(405);
        $this->actingAs($candidate)->put($url)->assertStatus(405);
        $this->actingAs($candidate)->delete($url)->assertStatus(405);

        $this->assertDatabaseCount('agreements', 1);
    }
}
