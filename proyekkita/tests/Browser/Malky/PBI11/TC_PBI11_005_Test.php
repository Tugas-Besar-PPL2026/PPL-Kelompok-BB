<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-005 | Exception - Pernyataan belum dicentang | Negatif
 * Tombol Ajukan hanya aktif saat pernyataan dicentang
 */
class TC_PBI11_005_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_005_tombol_ajukan_aktif_hanya_saat_pernyataan_dicentang(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 4: pernyataan belum dicentang
            $this->bukaHalamanTinjau($this->masuk($browser, $umkm), $project)
                ->assertButtonDisabled('@ajukan-moderasi')
                // Langkah 5: centang
                ->check('@pernyataan')
                ->assertButtonEnabled('@ajukan-moderasi')
                // Langkah 6: lepas centang
                ->uncheck('@pernyataan')
                ->assertButtonDisabled('@ajukan-moderasi');
        });

        $this->assertSame(ProjectStatus::Draft, $project->refresh()->status);
        $this->assertSame(0, Notification::count());
    }
}
