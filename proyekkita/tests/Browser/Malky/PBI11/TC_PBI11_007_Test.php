<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-007 | Exception - Tenggat sudah lewat | Negatif
 * Draf yang tenggat lamarannya sudah lewat tidak bisa ditinjau
 */
class TC_PBI11_007_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_007_draf_dengan_tenggat_lewat_tidak_bisa_ditinjau(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm, ['application_deadline' => now()->subDay()->toDateString()]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project);
            $this->tinjauAjukan($browser)
                ->waitForText('Tenggat lamaran paling cepat besok.', 15)
                ->assertPathIs("/umkm/proyek/{$project->id}/ubah");
        });

        $this->assertSame(ProjectStatus::Draft, $project->refresh()->status);
    }
}
