<?php

namespace Tests\Browser\Malky\PBI9;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-004 | Update - Perbaiki proyek | Positif
 * UMKM membuka proyek berstatus Perlu Perbaikan dan menyimpan perbaikannya
 */
class TC_PBI9_004_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_004_proyek_perlu_perbaikan_dibuka_dan_disimpan_ulang(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm, ['status' => ProjectStatus::RevisionRequested]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->perbaikiProyek($this->masuk($browser, $umkm), $project)
                ->assertInputValue('title', self::JUDUL_AWAL)
                ->type('description', self::DESKRIPSI_PERBAIKAN);
            $this->simpanDraf($browser)
                ->waitForText('Draf proyek diperbarui.', 15);
        });

        $project->refresh();
        $this->assertSame(self::DESKRIPSI_PERBAIKAN, $project->description);
        $this->assertSame(ProjectStatus::RevisionRequested, $project->status);
    }
}
