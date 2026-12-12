<?php

namespace Tests\Browser\Malky\PBI10;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI10-008 | Exception - Jumlah termin tidak sama dengan total | Negatif
 * Jumlah nominal termin lebih kecil dari total kompensasi
 */
class TC_PBI10_008_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi10_008_jumlah_termin_tidak_sama_dengan_total_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihBertahap($browser, [['1000000', self::TERMIN_1], ['1000000', self::TERMIN_2]])
                ->assertSeeIn('@status-termin', 'Jumlah termin belum sesuai total kompensasi');
            $this->simpanDraf($browser)
                ->waitForText('Jumlah nominal termin harus sama dengan total kompensasi.', 15)
                ->assertPathIs('/umkm/proyek/buat');
        });

        $this->assertSame(0, Project::count());
    }
}
