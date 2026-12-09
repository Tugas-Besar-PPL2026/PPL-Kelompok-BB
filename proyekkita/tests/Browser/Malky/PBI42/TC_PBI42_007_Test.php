<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-007 | Exception - Tanpa pelamar aktif | Negatif
 * Proyek tanpa pelamar aktif tidak mengirim notifikasi
 */
class TC_PBI42_007_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_007_proyek_tanpa_pelamar_aktif_tidak_memberi_tahu(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekFotoTanpaPelamar($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: ubah deskripsi
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('description')->type('description', self::DESKRIPSI_FOTO_BARU)
                ->waitFor('@pelamar-tanpa-aktif')
                ->assertSeeIn('@panel-pelamar', self::TANPA_AKTIF)
                ->assertMissing('@pelamar-tanpa-material');

            // Langkah 4: simpan
            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan.')
                ->assertDontSee('pelamar diberi tahu');
        });
    }
}
