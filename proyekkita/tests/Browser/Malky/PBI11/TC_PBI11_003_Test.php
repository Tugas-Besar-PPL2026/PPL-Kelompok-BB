<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-003 | Read - Kembali ke form draf | Positif
 * Tombol Kembali Ubah Draf membuka form draf dari halaman Tinjau
 */
class TC_PBI11_003_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_003_tombol_kembali_ubah_draf_membuka_form_draf(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaHalamanTinjau($this->masuk($browser, $umkm), $project);
            $browser->script('window.scrollTo(0, 0);');
            $browser->clickAndWaitForReload('@kembali-ubah')
                ->assertPathIs("/umkm/proyek/{$project->id}/ubah")
                ->assertInputValue('title', self::JUDUL_AWAL)
                ->assertInputValue('quota', '2');
        });

        $this->assertSame(ProjectStatus::Draft, $project->refresh()->status);
    }
}
