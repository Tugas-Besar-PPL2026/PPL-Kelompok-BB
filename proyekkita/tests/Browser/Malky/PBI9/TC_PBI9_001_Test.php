<?php

namespace Tests\Browser\Malky\PBI9;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-001 | Create - Simpan draf proyek baru | Positif
 * UMKM menyimpan draf proyek baru dengan semua kolom valid
 */
class TC_PBI9_001_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_001_umkm_menyimpan_draf_proyek_baru(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihSekaliBayar($browser, self::KONDISI_SEKALI);
            $this->simpanDraf($browser)
                ->waitForText('Draf proyek disimpan.', 15)
                ->assertPathIs('/umkm/proyek/' . Project::sole()->id . '/ubah')
                ->assertInputValue('title', self::JUDUL);
        });

        $project = Project::sole();
        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertSame($umkm->umkmProfile->id, $project->umkm_profile_id);
        $this->assertSame(2, $project->quota);
        $this->assertEqualsCanonicalizing(['Desain Kemasan', 'Figma'], $project->skills->pluck('name')->all());
    }
}
