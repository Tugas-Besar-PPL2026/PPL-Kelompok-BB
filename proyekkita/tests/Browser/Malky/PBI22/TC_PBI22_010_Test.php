<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-010 | Read - Batal | Positif
 * Tombol Batal kembali ke Proyek Saya tanpa menyimpan
 */
class TC_PBI22_010_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_010_batal_kembali_tanpa_menyimpan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('title')->type('title', self::JUDUL_BARU);

            $browser->script('window.scrollTo(0, 0);');
            $browser->clickAndWaitForReload('@batal-ubah')
                ->assertPathIs('/umkm/proyek')
                ->assertDontSee('Perubahan proyek disimpan.')
                ->assertSeeIn('@kartu-proyek-' . $project->id, self::JUDUL)
                ->assertDontSeeIn('@kartu-proyek-' . $project->id, 'Edisi 2027');
        });

        $this->assertSame(self::JUDUL, $project->refresh()->title);
    }
}
