<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-003 (Positif) - Pengguna belum memiliki notifikasi.
 *
 * Precondition: akun kandidat baru (didaftarkan lewat UI) tanpa notifikasi.
 * Expected    : Tampil 'Belum ada notifikasi.'. Badge lonceng tidak tampil.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-003')]
class TC_PBI41_003_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_003_keadaan_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $this->assertSame([], $this->pesanMilik($this->idPengguna($kandidat)), 'Precondition: kandidat baru tanpa notifikasi.');

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $kandidat);
            $this->bukaLewatLonceng($browser);

            // Langkah 6: amati halaman dan lonceng.
            $browser->assertSeeIn('@notifikasi-kosong', 'Belum ada notifikasi.')
                ->assertMissing('@daftar-notifikasi')
                ->assertMissing('@badge-lonceng');
            $this->bukti($browser, 'TC_PBI41_003');
        });
    }
}
