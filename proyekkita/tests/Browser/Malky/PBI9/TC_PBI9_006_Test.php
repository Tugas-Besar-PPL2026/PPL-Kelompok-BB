<?php

namespace Tests\Browser\Malky\PBI9;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-006 | Exception - Urutan tanggal | Negatif
 * Tenggat lamaran hari ini dan target penyelesaian sebelum tenggat
 */
class TC_PBI9_006_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_006_tenggat_hari_ini_dan_target_sebelum_tenggat_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)), [
                'tenggat' => now()->toDateString(),
                'target' => now()->subDay()->toDateString(),
            ]);
            $this->pilihSekaliBayar($browser, self::KONDISI_SEKALI);
            $this->simpanDraf($browser)
                ->waitForText('Tenggat lamaran paling cepat besok.', 15)
                ->assertSee('Target penyelesaian harus setelah tenggat lamaran.')
                ->assertPathIs('/umkm/proyek/buat')
                ->assertInputValue('title', self::JUDUL)
                ->assertInputValue('quota', '2')
                ->assertInputValue('total_compensation', '2500000');
        });

        $this->assertSame(0, Project::count());
    }
}
