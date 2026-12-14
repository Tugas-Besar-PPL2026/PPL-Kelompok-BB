<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-001 | Create - Bertahap dua termin | Positif
 * UMKM menyimpan skema pembayaran bertahap dengan dua termin
 */
class TC_PBI10_001_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_001_menyimpan_skema_bertahap_dua_termin(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihBertahap($browser, [['1250000', self::TERMIN_1], ['1250000', self::TERMIN_2]])
                ->assertSeeIn('@status-termin', 'Jumlah termin sesuai total kompensasi');
            $this->simpanDraf($browser)->waitForText('Draf proyek disimpan.', 15);
        });

        $this->assertSame([
            [1, 1250000.0, self::TERMIN_1],
            [2, 1250000.0, self::TERMIN_2],
        ], $this->terminTersimpan(Project::sole()));
    }
}
