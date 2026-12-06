<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-006 | Exception - Kolom wajib kosong | Negatif
 * Judul dan Deskripsi dikosongkan lalu disimpan
 */
class TC_PBI22_006_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_006_judul_dan_deskripsi_kosong_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('title')
                ->clear('description');

            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Judul proyek wajib diisi.', 15)
                ->assertSee('Deskripsi pekerjaan wajib diisi.')
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui")
                ->assertInputValue('quota', '2')
                ->assertSelected('category_id', (string) $this->kategori('Desain Grafis & Branding')->id);

            $this->bukaProyekSaya($browser)
                ->assertSeeIn('@kartu-proyek-' . $project->id, self::JUDUL);
        });

        $this->assertSame(self::JUDUL, $project->refresh()->title);
    }
}
