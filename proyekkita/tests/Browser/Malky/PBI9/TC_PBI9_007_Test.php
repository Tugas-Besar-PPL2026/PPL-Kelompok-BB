<?php

namespace Tests\Browser\Malky\PBI9;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-007 | Exception - Batas panjang judul | Batas
 * Judul lebih dari 150 karakter diketik di form
 */
class TC_PBI9_007_Test extends DrafProyekDuskTestCase
{
    private const JUDUL_151 = 'Redesain Label Kemasan, Katalog Produk Digital, Banner Marketplace, dan Konten Media Sosial untuk Tiga Varian Biji Kopi Unggulan Kopi Nusantara Bandung';

    public function test_tc_pbi9_007_judul_tidak_bisa_lebih_dari_150_karakter(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $judul150 = mb_substr(self::JUDUL_151, 0, 150);

        $this->browse(function (Browser $browser) use ($umkm, $judul150) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)), ['judul' => self::JUDUL_151]);
            $this->pilihSekaliBayar($browser, self::KONDISI_SEKALI);
            $browser->assertInputValue('title', $judul150);
            $this->simpanDraf($browser)->waitForText('Draf proyek disimpan.', 15);
        });

        $this->assertSame(151, mb_strlen(self::JUDUL_151));
        $this->assertSame($judul150, Project::sole()->title);
    }
}
