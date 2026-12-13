<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-010 | Exception - Termin terakhir | Negatif
 * Termin terakhir yang tersisa tidak bisa dihapus
 */
class TC_PBI10_010_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_010_termin_terakhir_tidak_bisa_dihapus(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->bukaFormBuatProyek($this->masuk($browser, $umkm))
                ->type('total_compensation', '2500000')
                ->click('@cara-bertahap')
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 2")
                ->assertEnabled($this->tombolHapusTermin(1))
                ->assertEnabled($this->tombolHapusTermin(2))
                ->click($this->tombolHapusTermin(2))
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 1")
                ->assertDisabled($this->tombolHapusTermin(1));
            $this->assertSame(1, $this->jumlahBarisTermin($browser));
        });
    }
}
