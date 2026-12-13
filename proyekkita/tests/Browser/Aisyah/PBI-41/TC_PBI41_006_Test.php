<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-006 (Positif) - UMKM membuka notifikasi lamaran baru.
 *
 * Precondition (lewat UI): UMKM terverifikasi dengan proyek terbit; kandidat melamar sehingga UMKM menerima
 *               notifikasi "{nama kandidat} melamar proyek {judul}.".
 * Expected    : Diarahkan ke Seleksi Kandidat proyek terkait (/umkm/seleksi?proyek={id}); notifikasi menjadi dibaca.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-006')]
class TC_PBI41_006_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_006_buka_notifikasi_lamaran_umkm(): void
    {
        $this->browse(function (Browser $browser) {
            $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
            $proyek = $this->siapkanProyekTerbit($browser, $umkm, 'Desain Menu Musiman Kedai', 1);
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $this->lamar($browser, $kandidat, $proyek);

            $pesan = "{$kandidat['nama']} melamar proyek {$proyek['judul']}.";
            $notifikasiId = $this->idNotifikasi($this->idPengguna($umkm), 'lamaran_baru', $pesan);

            // Langkah 1-5: login UMKM, klik lonceng.
            $this->masuk($browser, $umkm);
            $this->bukaLewatLonceng($browser);
            $browser->assertSeeIn("@notifikasi-{$notifikasiId}", $pesan)
                ->assertSeeIn("@notifikasi-{$notifikasiId}", 'Lamaran');

            // Langkah 6: klik notifikasi lamaran baru.
            $browser->click("@lihat-aktivitas-{$notifikasiId}")
                ->waitForLocation('/umkm/seleksi', 20)
                ->assertQueryStringHas('proyek', (string) $proyek['id'])
                ->waitForText($kandidat['nama'], 20);
            $this->bukti($browser, 'TC_PBI41_006');

            $this->assertTrue($this->sudahDibaca($notifikasiId), 'Notifikasi menjadi dibaca.');
        });
    }
}
