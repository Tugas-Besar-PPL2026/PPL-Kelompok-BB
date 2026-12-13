<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-006 | Update - Ganti cara pembayaran | Positif
 * Draf bertahap diubah menjadi sekali bayar
 */
class TC_PBI10_006_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_006_mengganti_bertahap_menjadi_sekali_bayar(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project);
            $this->pilihSekaliBayar($browser, 'Pelunasan setelah file desain final diserahkan');
            $this->assertSame(1, $this->jumlahBarisTermin($browser));
            $this->simpanDraf($browser)->waitForText('Draf proyek diperbarui.', 15);
        });

        $this->assertSame([[1, 3000000.0, 'Pelunasan setelah file desain final diserahkan']], $this->terminTersimpan($project));
    }
}
