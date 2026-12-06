<?php

namespace Tests\Browser\Malky\PBI22;

use App\Enums\ApplicationStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-008 | Exception - Batas kuota | Batas
 * Kuota tidak bisa lebih kecil dari jumlah kandidat diterima, tetapi boleh sama
 */
class TC_PBI22_008_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_008_kuota_tidak_boleh_kurang_dari_kandidat_diterima(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm, 3);
        $this->buatPelamar($project, [
            'Fajar Ramadhan' => ['fajar@kandidat.test', ApplicationStatus::Accepted],
            'Salsa Nabila' => ['salsa@kandidat.test', ApplicationStatus::Accepted],
            'Dimas Pratama' => ['dimas@kandidat.test', ApplicationStatus::Pending],
            'Wulan Sari' => ['wulan@kandidat.test', ApplicationStatus::Rejected],
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Input A: kuota 1
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('quota')->type('quota', '1');
            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Kuota tidak boleh kurang dari jumlah kandidat yang sudah diterima (2 orang).', 15)
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui");

            $this->assertSame(3, $project->refresh()->quota);

            // Input B: kuota 2
            $browser->clear('quota')->type('quota', '2');
            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Perubahan proyek disimpan.', 15)
                ->assertPathIs('/umkm/proyek');
        });

        $this->assertSame(2, $project->refresh()->quota);
    }
}
