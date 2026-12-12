<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-010 (Positif) - Tandai semua notifikasi sebagai dibaca.
 *
 * Precondition: kandidat A (5 belum dibaca) dan kandidat B (2 belum dibaca), akun lewat UI, notifikasi data uji.
 * Expected    : Semua notifikasi kandidat A menjadi dibaca dan badge lonceng hilang.
 *               Notifikasi kandidat B tetap 2 belum dibaca.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-010')]
class TC_PBI41_010_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_010_tandai_semua_dibaca_hanya_milik_sendiri(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidatA = $this->daftarKandidat($browser, 'KA');
            $kandidatB = $this->daftarKandidat($browser, 'KB');
            $idA = $this->idPengguna($kandidatA);
            $idB = $this->idPengguna($kandidatB);
            $this->buatNotifikasiUji($idA, 5, 5);
            $this->buatNotifikasiUji($idB, 2, 2);

            // Langkah 1-5: login kandidat A, klik lonceng.
            $this->masuk($browser, $kandidatA);
            $this->bukaLewatLonceng($browser);
            $this->assertSame(5, $this->angkaBadge($browser));

            // Langkah 6: klik 'Tandai semua dibaca'.
            $browser->waitForReload(fn (Browser $b) => $b->click('@tandai-semua-dibaca'), 20)
                ->assertSee('Semua notifikasi ditandai sudah dibaca.')
                ->assertMissing('@badge-lonceng')
                ->assertMissing('@penanda-belum-dibaca');
            $this->bukti($browser, 'TC_PBI41_010');

            // Langkah 7: badge dan data notifikasi kandidat B.
            $this->assertSame(0, $this->jumlahBelumDibaca($idA), 'Semua notifikasi kandidat A dibaca.');
            $this->assertSame(2, $this->jumlahBelumDibaca($idB), 'Notifikasi kandidat B tetap 2 belum dibaca.');
        });
    }
}
