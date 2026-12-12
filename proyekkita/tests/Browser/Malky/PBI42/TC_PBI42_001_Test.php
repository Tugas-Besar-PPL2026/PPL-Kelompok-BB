<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-001 | Read - Panel tanpa perubahan | Positif
 * Panel Pelamar yang Diberi Tahu saat halaman baru dibuka
 */
class TC_PBI42_001_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_001_panel_tanpa_perubahan_material(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->assertSee('Pelamar yang Diberi Tahu');

            $this->assertPanelTanpaMaterial($browser);
        });
    }
}
