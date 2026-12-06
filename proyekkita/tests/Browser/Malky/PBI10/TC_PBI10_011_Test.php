<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-011 | Exception - Nominal dan kondisi tidak valid | Negatif
 * Nominal termin 0 lalu kondisi pembayaran kosong
 */
class TC_PBI10_011_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_011_nominal_nol_dan_kondisi_kosong_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            // Input A: termin 1 Rp0
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihBertahap($browser, [['0', self::TERMIN_1], ['2500000', self::TERMIN_2]]);
            $this->simpanDraf($browser)
                ->pause(1000)
                ->assertPathIs('/umkm/proyek/buat')
                ->assertDontSee('Draf proyek disimpan.');
            $this->assertTrue($browser->script("return document.querySelector('#tabel-termin tbody tr:nth-child(1) .term-amount').validity.rangeUnderflow;")[0]);
            $this->assertSame(0, Project::count());

            // Input B: nominal benar, kondisi termin 2 kosong
            $this->isiNominalTermin($browser, 1, '1250000');
            $this->isiNominalTermin($browser, 2, '1250000');
            $browser->clear($this->kondisiTermin(2));
            $this->simpanDraf($browser)
                ->waitForText('Kondisi pembayaran wajib diisi.', 15)
                ->assertPathIs('/umkm/proyek/buat');
        });

        $this->assertSame(0, Project::count());
    }
}
