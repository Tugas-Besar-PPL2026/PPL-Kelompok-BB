<?php

namespace Tests\Browser\Malky\PBI9;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-003 | Update - Ubah draf | Positif
 * UMKM mengubah judul, kuota, dan keterampilan draf miliknya
 */
class TC_PBI9_003_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_003_umkm_mengubah_judul_kuota_dan_keterampilan_draf(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekAwal($umkm, [], null, ['Figma']);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->lanjutkanDraf($this->masuk($browser, $umkm), $project)
                ->type('title', 'Redesain Label Kemasan Kopi Gayo Edisi Ramadan')
                ->type('quota', '3')
                ->click('@skill-' . $this->keterampilan('Figma')->id)
                ->click('@skill-' . $this->keterampilan('Copywriting')->id);
            $this->simpanDraf($browser)
                ->waitForText('Draf proyek diperbarui.', 15);
        });

        $project->refresh();
        $this->assertSame('Redesain Label Kemasan Kopi Gayo Edisi Ramadan', $project->title);
        $this->assertSame(3, $project->quota);
        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertSame(['Copywriting'], $project->skills->pluck('name')->all());
    }
}
