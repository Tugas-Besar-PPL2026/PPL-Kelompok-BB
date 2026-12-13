<?php

namespace Tests\Browser\Malky\PBI11;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-001 | Read - Halaman Tinjau & Ajukan | Positif
 * Tombol Tinjau & Ajukan menyimpan draf lalu membuka pratinjau dan syarat
 */
class TC_PBI11_001_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_001_tombol_tinjau_dan_ajukan_membuka_pratinjau_dan_syarat(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihBertahap($browser, [['1250000', self::TERMIN_1], ['1250000', self::TERMIN_2]]);
            $this->tinjauAjukan($browser)
                ->waitForText('Draf proyek disimpan. Periksa kembali sebelum mengajukan.', 15)
                ->assertPathIs('/umkm/proyek/' . Project::sole()->id . '/tinjau')
                ->assertSee(self::JUDUL)
                ->assertSee('Desain Grafis & Branding')
                ->assertSee('Desain Kemasan')
                ->assertSee('Figma')
                ->assertSee(self::TERMIN_1)
                ->assertSee(self::TERMIN_2)
                ->assertSee('Rp2.500.000')
                ->assertSeeIn('@status-proyek', 'Draf');

            foreach (['verified', 'complete', 'deadline', 'target', 'terms'] as $syarat) {
                $browser->assertPresent('[dusk="syarat-' . $syarat . '"].ok');
            }

            $browser->assertButtonDisabled('@ajukan-moderasi');
        });
    }
}
