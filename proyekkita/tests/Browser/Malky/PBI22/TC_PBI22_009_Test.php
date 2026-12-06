<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-009 | Exception - Tanpa perubahan | Negatif
 * Simpan Perubahan ditekan tanpa mengubah kolom apa pun
 */
class TC_PBI22_009_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_009_simpan_tanpa_perubahan_menampilkan_peringatan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $sebelum = $project->fresh()->updated_at->toDateTimeString();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);

            $this->tekan($browser, '@simpan-perubahan')
                ->waitFor('@peringatan', 15)
                ->assertSeeIn('@peringatan', 'Tidak ada perubahan yang disimpan.')
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui")
                ->assertDontSee('Perubahan proyek disimpan.');
        });

        $this->assertSame($sebelum, $project->fresh()->updated_at->toDateTimeString());
    }
}
