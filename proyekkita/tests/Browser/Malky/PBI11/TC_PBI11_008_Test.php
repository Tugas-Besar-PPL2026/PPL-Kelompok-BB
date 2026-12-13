<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-008 | Exception - Target tidak setelah tenggat | Negatif
 * Draf yang targetnya sama dengan tenggat tidak bisa ditinjau
 */
class TC_PBI11_008_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_008_draf_dengan_target_sama_dengan_tenggat_tidak_bisa_ditinjau(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $tanggal = now()->addDays(10)->toDateString();
        $project = $this->buatProyekAwal($umkm, ['application_deadline' => $tanggal, 'target_completion_date' => $tanggal]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project);
            $this->tinjauAjukan($browser)
                ->waitForText('Target penyelesaian harus setelah tenggat lamaran.', 15)
                ->assertPathIs("/umkm/proyek/{$project->id}/ubah");
        });

        $this->assertSame(ProjectStatus::Draft, $project->refresh()->status);
    }
}
