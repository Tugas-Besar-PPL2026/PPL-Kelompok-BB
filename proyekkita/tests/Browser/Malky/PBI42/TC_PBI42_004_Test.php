<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-004 | Create - Kirim notifikasi | Positif
 * Perubahan deskripsi disimpan dan pelamar aktif diberi tahu
 */
class TC_PBI42_004_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_004_perubahan_deskripsi_disimpan_dan_pelamar_diberi_tahu(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('description')->type('description', self::DESKRIPSI_BARU)
                ->waitFor('@jumlah-penerima');

            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan. 3 pelamar diberi tahu.');
        });
    }
}
