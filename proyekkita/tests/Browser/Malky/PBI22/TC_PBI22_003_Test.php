<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-003 | Read - Info terbaru di sisi kandidat | Positif
 * Kandidat melihat judul dan kuota terbaru setelah proyek diubah
 */
class TC_PBI22_003_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_003_kandidat_melihat_judul_dan_kuota_terbaru(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $nadia = $this->buatKandidat('Nadia Putri', 'nadia@kandidat.test');

        $this->browse(function (Browser $browser) use ($umkm, $project, $nadia) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('title')->type('title', self::JUDUL_BARU)
                ->clear('quota')->type('quota', '3');

            $this->tekan($browser, '@simpan-perubahan')->waitForText('Perubahan proyek disimpan.', 15);
            $this->keluar($browser);

            $this->masuk($browser, $nadia)
                ->clickLink('Eksplor Proyek')
                ->waitFor('@cari-proyek')
                ->type('@cari-proyek', 'Edisi 2027')
                ->press('@terapkan-filter')
                ->waitForText(self::JUDUL_BARU, 15)
                ->clickAndWaitForReload('@lihat-detail')
                ->assertSee(self::JUDUL_BARU)
                ->assertSee('Kuota kandidat')
                ->assertSee('3 orang');
        });
    }
}
