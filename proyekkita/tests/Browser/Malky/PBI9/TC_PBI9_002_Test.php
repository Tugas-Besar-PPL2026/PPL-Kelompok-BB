<?php

namespace Tests\Browser\Malky\PBI9;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-002 | Read - Lanjutkan draf | Positif
 * Tombol Lanjutkan Draf membuka form dengan data draf yang tersimpan
 */
class TC_PBI9_002_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_002_lanjutkan_draf_menampilkan_data_tersimpan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm, [
            'title' => 'Katalog Digital Kopi Gayo',
            'description' => 'Menyusun katalog digital untuk tiga varian kopi Gayo yang akan dibagikan ke reseller.',
            'quota' => 4,
            'total_compensation' => 3000000,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project)
                ->assertInputValue('title', 'Katalog Digital Kopi Gayo')
                ->assertSelected('category_id', (string) $this->kategori('Desain Grafis & Branding')->id)
                ->assertInputValue('description', 'Menyusun katalog digital untuk tiga varian kopi Gayo yang akan dibagikan ke reseller.')
                ->assertInputValue('quota', '4')
                ->assertInputValue('total_compensation', '3000000');
        });
    }
}
