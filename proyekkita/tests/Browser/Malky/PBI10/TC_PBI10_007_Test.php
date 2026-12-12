<?php

namespace Tests\Browser\Malky\PBI10;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-007 | Delete - Hapus termin | Positif
 * UMKM menghapus termin di tengah, nomor termin disusun ulang
 */
class TC_PBI10_007_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_007_menghapus_termin_tengah(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm, ['total_compensation' => 2500000], [
            [1000000, 'Termin A: uang muka setelah kesepakatan aktif'],
            [500000, 'Termin B: setelah draf desain pertama dikirim'],
            [1000000, 'Termin C: pelunasan setelah file final diserahkan'],
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project)
                ->click($this->tombolHapusTermin(2))
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length === 2")
                ->type('total_compensation', '2000000')
                ->assertSeeIn('@status-termin', 'Jumlah termin sesuai total kompensasi');
            $this->simpanDraf($browser)->waitForText('Draf proyek diperbarui.', 15);
        });

        $this->assertSame([
            [1, 1000000.0, 'Termin A: uang muka setelah kesepakatan aktif'],
            [2, 1000000.0, 'Termin C: pelunasan setelah file final diserahkan'],
        ], $this->terminTersimpan($project));
    }
}
