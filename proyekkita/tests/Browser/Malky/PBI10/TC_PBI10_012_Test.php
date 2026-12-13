<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-012 | Exception - Batas panjang kondisi | Batas
 * Kondisi pembayaran lebih dari 255 karakter diketik di form
 */
class TC_PBI10_012_Test extends DrafProyekDuskTestCase
{
    private const KALIMAT = 'Pelunasan dibayar setelah file desain final diserahkan dan disetujui pemilik usaha.';

    public function test_tc_pbi10_012_kondisi_termin_tidak_bisa_lebih_dari_255_karakter(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $kondisi = implode(' ', array_fill(0, 4, self::KALIMAT));
        $kondisi255 = mb_substr($kondisi, 0, 255);

        $this->browse(function (Browser $browser) use ($umkm, $kondisi, $kondisi255) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihSekaliBayar($browser, $kondisi)
                ->assertInputValue($this->kondisiTermin(1), $kondisi255);
            $this->simpanDraf($browser)->waitForText('Draf proyek disimpan.', 15);
        });

        $this->assertGreaterThan(255, mb_strlen($kondisi));
        $this->assertSame($kondisi255, Project::sole()->paymentTerms()->sole()->condition);
    }
}
