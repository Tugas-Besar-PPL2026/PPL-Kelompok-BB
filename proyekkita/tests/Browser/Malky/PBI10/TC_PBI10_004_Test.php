<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-004 | Read - Termin tersimpan | Positif
 * Termin yang sudah tersimpan tampil saat draf dilanjutkan
 */
class TC_PBI10_004_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_004_termin_tersimpan_tampil_saat_lanjutkan_draf(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project)
                ->assertRadioSelected('payment_method', 'bertahap')
                ->assertInputValue($this->nominalTermin(1), '1500000')
                ->assertInputValue($this->kondisiTermin(1), 'Uang muka setelah kesepakatan kerja disetujui kedua pihak')
                ->assertInputValue($this->nominalTermin(2), '1500000')
                ->assertInputValue($this->kondisiTermin(2), 'Pelunasan setelah file desain final diserahkan')
                ->assertSeeIn('@status-termin', 'Jumlah termin sesuai total kompensasi');
        });
    }
}
