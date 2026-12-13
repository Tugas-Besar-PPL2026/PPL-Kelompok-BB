<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-007 (Positif) - Admin membuka notifikasi proyek menunggu moderasi.
 *
 * Precondition (lewat UI): UMKM terverifikasi mengajukan proyek ke moderasi, sehingga Admin menerima
 *               notifikasi "Proyek baru menunggu moderasi: {judul}" dari ProjectService.
 * Expected    : Diarahkan ke Moderasi Proyek dengan proyek terkait terpilih (/admin/moderasi-proyek?project={id});
 *               notifikasi menjadi dibaca.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-007')]
class TC_PBI41_007_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_007_buka_notifikasi_moderasi_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
            $proyek = $this->buatProyek($browser, $umkm, 'Desain Menu Musiman Kedai', 1);

            $admin = $this->akunAdmin();
            $pesan = "Proyek baru menunggu moderasi: {$proyek['judul']}";
            $notifikasiId = $this->idNotifikasi($this->idPengguna($admin), 'proyek', $pesan);

            // Langkah 1-5: login Admin, klik lonceng.
            $this->masuk($browser, $admin);
            $this->bukaLewatLonceng($browser);
            $browser->assertSeeIn("@notifikasi-{$notifikasiId}", $pesan);

            // Langkah 6: klik notifikasi proyek menunggu moderasi.
            $browser->click("@lihat-aktivitas-{$notifikasiId}")
                ->waitForLocation('/admin/moderasi-proyek', 20)
                ->assertQueryStringHas('project', (string) $proyek['id'])
                ->waitForText($proyek['judul'], 20)
                ->assertSee('Simpan Keputusan');
            $this->bukti($browser, 'TC_PBI41_007');

            $this->assertTrue($this->sudahDibaca($notifikasiId), 'Notifikasi menjadi dibaca.');
        });
    }
}
