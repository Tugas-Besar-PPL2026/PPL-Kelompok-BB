<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-006 | Exception - Perubahan non-material | Negatif
 * Perubahan judul dan kuota tidak mengirim notifikasi
 */
class TC_PBI42_006_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_006_perubahan_judul_dan_kuota_tidak_memberi_tahu(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: ubah judul dan kuota
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('title')->type('title', self::JUDUL_BARU)
                ->clear('quota')->type('quota', '3')
                ->waitFor('@diubah-quota');
            $this->assertPanelTanpaMaterial($browser);

            // Langkah 4: simpan
            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan.')
                ->assertDontSee('pelamar diberi tahu');
        });
    }
}
