<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-002 | Create - Sekali bayar | Positif
 * UMKM menyimpan skema sekali bayar
 */
class TC_PBI10_002_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_002_menyimpan_skema_sekali_bayar(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihSekaliBayar($browser, self::TERMIN_2);
            $this->simpanDraf($browser)->waitForText('Draf proyek disimpan.', 15);
        });

        $this->assertSame([[1, 2500000.0, self::TERMIN_2]], $this->terminTersimpan(Project::sole()));
    }
}
