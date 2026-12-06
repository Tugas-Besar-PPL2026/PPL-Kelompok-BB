<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-005 | Update - Tambah termin | Positif
 * UMKM menambah termin ketiga saat melanjutkan draf
 */
class TC_PBI10_005_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_005_menambah_termin_ketiga(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project)
                ->click('@tambah-termin')
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 3");

            foreach ([1, 2, 3] as $baris) {
                $this->isiNominalTermin($browser, $baris, '1000000');
            }
            $this->isiKondisiTermin($browser, 2, 'Setelah draf desain pertama dikirim');
            $this->isiKondisiTermin($browser, 3, 'Pelunasan setelah file desain final diserahkan');

            $browser->assertSeeIn('@status-termin', 'Jumlah termin sesuai total kompensasi');
            $this->simpanDraf($browser)->waitForText('Draf proyek diperbarui.', 15);
        });

        $this->assertSame([
            [1, 1000000.0, 'Uang muka setelah kesepakatan kerja disetujui kedua pihak'],
            [2, 1000000.0, 'Setelah draf desain pertama dikirim'],
            [3, 1000000.0, 'Pelunasan setelah file desain final diserahkan'],
        ], $this->terminTersimpan($project));
    }
}
