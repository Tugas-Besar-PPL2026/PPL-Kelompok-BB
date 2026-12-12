<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-005 | Update - Lamaran tetap utuh | Positif
 * Jumlah dan status lamaran tidak berubah setelah proyek diubah
 */
class TC_PBI22_005_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_005_status_lamaran_tetap_setelah_proyek_diubah(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $pelamar = $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project, $pelamar) {
            // Langkah 2: catat daftar pelamar
            $this->bukaProyekSaya($this->masuk($browser, $umkm))
                ->clickAndWaitForReload('@lihat-pelamar-proyek-' . $project->id);
            $this->assertStatusPelamar($browser, $pelamar);

            // Langkah 3-4: ubah deskripsi
            $this->bukaUbahProyek($browser, $project)
                ->clear('description')->type('description', self::DESKRIPSI_BARU);
            $this->tekan($browser, '@simpan-perubahan')->waitForText('Perubahan proyek disimpan.', 15);

            // Langkah 5: lihat pelamar lagi
            $browser->clickAndWaitForReload('@lihat-pelamar-proyek-' . $project->id);
            $this->assertStatusPelamar($browser, $pelamar);
        });

        $this->assertSame(self::DESKRIPSI_BARU, $project->refresh()->description);
        $this->assertSame(4, $project->applications()->count());
    }
}
