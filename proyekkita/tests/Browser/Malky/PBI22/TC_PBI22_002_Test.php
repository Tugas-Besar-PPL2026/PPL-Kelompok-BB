<?php

namespace Tests\Browser\Malky\PBI22;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-002 | Update - Simpan perubahan | Positif
 * UMKM mengubah judul, kuota, dan keterampilan proyek Dipublikasikan
 */
class TC_PBI22_002_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_002_umkm_mengubah_judul_kuota_dan_keterampilan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('title')->type('title', self::JUDUL_BARU)
                ->clear('quota')->type('quota', '3')
                ->click('@skill-' . $this->keterampilan('Copywriting')->id);

            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Perubahan proyek disimpan.', 15)
                ->assertPathIs('/umkm/proyek')
                ->assertSeeIn('@kartu-proyek-' . $project->id, self::JUDUL_BARU)
                ->assertSeeIn('@status-proyek-' . $project->id, 'Dipublikasikan');
        });

        $project->refresh();
        $this->assertSame(self::JUDUL_BARU, $project->title);
        $this->assertSame(3, $project->quota);
        $this->assertSame(ProjectStatus::Published, $project->status);
        $this->assertEqualsCanonicalizing(['Desain Kemasan', 'Figma', 'Copywriting'], $project->skills->pluck('name')->all());
    }
}
