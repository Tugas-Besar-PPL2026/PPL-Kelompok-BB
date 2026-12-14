<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-003 | Read - Tampilan form sekali bayar | Positif
 * Mode sekali bayar mengunci nominal dan menyembunyikan tombol Tambah termin
 */
class TC_PBI10_003_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_003_sekali_bayar_mengunci_nominal_dan_bertahap_menambah_baris(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            // Langkah 3-4: total kompensasi lalu Sekali bayar
            $this->bukaFormBuatProyek($this->masuk($browser, $umkm))
                ->type('total_compensation', '2500000')
                ->click('@cara-sekali');
            $this->assertSame(1, $this->jumlahBarisTermin($browser));
            $browser->assertInputValue($this->nominalTermin(1), '2500000')
                ->assertMissing('@tambah-termin');
            $this->assertTrue($browser->script("return document.querySelector('#tabel-termin tbody tr:nth-child(1) .term-amount').readOnly;")[0]);

            // Langkah 5: Bertahap
            $browser->click('@cara-bertahap')
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 2")
                ->assertVisible('@tambah-termin');
            $this->assertSame(2, $this->jumlahBarisTermin($browser));
        });
    }
}
