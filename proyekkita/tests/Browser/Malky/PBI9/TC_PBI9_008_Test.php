<?php

namespace Tests\Browser\Malky\PBI9;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-008 | Exception - Batas kuota dan kompensasi | Batas
 * Kuota 1001 dan total Rp10.000.000.000 tidak bisa disimpan, kuota 1000 dan total Rp9.999.999.999 bisa
 */
class TC_PBI9_008_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_008_batas_kuota_dan_total_kompensasi(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            // Input A: kuota 1001, total 10000000000
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)), [
                'kuota' => '1001',
                'total' => '10000000000',
            ]);
            $this->pilihSekaliBayar($browser, self::KONDISI_SEKALI);
            $this->simpanDraf($browser)
                ->pause(1000)
                ->assertPathIs('/umkm/proyek/buat')
                ->assertDontSee('Draf proyek disimpan.');
            $this->assertTrue($browser->script("return document.getElementById('quota').validity.rangeOverflow;")[0]);
            $this->assertTrue($browser->script("return document.getElementById('total_compensation').validity.rangeOverflow;")[0]);
            $this->assertSame(0, Project::count());

            // Input B: kuota 1000, total 9999999999
            $browser->type('quota', '1000')->type('total_compensation', '9999999999');
            $this->simpanDraf($browser)->waitForText('Draf proyek disimpan.', 15);
        });

        $project = Project::sole();
        $this->assertSame(1000, $project->quota);
        $this->assertEquals(9999999999, (float) $project->total_compensation);
    }
}
