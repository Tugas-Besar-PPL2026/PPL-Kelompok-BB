<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-004 | UI - Penanda perubahan | Positif
 * Badge Diubah dan Ringkasan Perubahan muncul saat kolom diubah dan hilang saat nilai dikembalikan
 */
class TC_PBI22_004_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_004_penanda_perubahan_muncul_lalu_hilang(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);
            $browser->script('window.__tidakDimuatUlang = true;');

            // Langkah 3: target penyelesaian hari ini + 45
            $this->isiTanggal($browser, 'target_completion_date', now()->addDays(45));
            $browser->waitFor('@diubah-target_completion_date')
                ->assertSeeIn('@diubah-target_completion_date', 'Diubah')
                ->assertSeeIn('@sebelumnya-target_completion_date', 'Sebelumnya: ' . $this->tanggalIndonesia(now()->addDays(30)))
                ->assertSeeIn('@perubahan-target_completion_date', 'Target penyelesaian')
                ->assertSeeIn('@perubahan-target_completion_date', 'Material')
                ->assertPresent('[dusk="perubahan-target_completion_date"] s')
                ->assertMissing('@ringkasan-kosong');

            // Langkah 4: kembali ke hari ini + 30
            $this->isiTanggal($browser, 'target_completion_date', now()->addDays(30));
            $browser->waitUntilMissing('@diubah-target_completion_date')
                ->assertMissing('@sebelumnya-target_completion_date')
                ->assertMissing('@perubahan-target_completion_date')
                ->assertVisible('@ringkasan-kosong');

            $this->assertTrue($browser->script('return window.__tidakDimuatUlang === true;')[0], 'Halaman dimuat ulang.');
        });
    }
}
