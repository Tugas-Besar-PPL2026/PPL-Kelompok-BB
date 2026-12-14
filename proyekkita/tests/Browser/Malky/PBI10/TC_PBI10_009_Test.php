<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-009 | Exception - Bertahap tinggal satu termin | Negatif
 * Pembayaran bertahap disimpan dengan satu termin
 */
class TC_PBI10_009_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_009_bertahap_dengan_satu_termin_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $browser->click('@cara-bertahap')
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 2")
                ->click($this->tombolHapusTermin(2))
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 1");
            $this->isiNominalTermin($browser, 1, '2500000');
            $this->isiKondisiTermin($browser, 1, self::TERMIN_2);
            $this->simpanDraf($browser)
                ->waitForText('Pembayaran bertahap minimal terdiri dari dua termin.', 15)
                ->assertPathIs('/umkm/proyek/buat');
        });

        $this->assertSame(0, Project::count());
    }
}
