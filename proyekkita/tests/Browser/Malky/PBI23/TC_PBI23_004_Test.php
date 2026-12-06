<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-004 | Update - Tutup proyek | Positif
 * UMKM menutup proyek dengan alasan yang dipilih
 */
class TC_PBI23_004_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_004_umkm_menutup_proyek_dengan_alasan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->tutupProyek($this->masuk($browser, $umkm), $project, 'Kebutuhan proyek sudah terpenuhi')
                ->assertSee('Proyek ditutup. 2 pelamar yang belum diputuskan diberi tahu.')
                ->assertSeeIn('@status-proyek-' . $project->id, 'Ditutup')
                ->assertMissing('@ubah-proyek-' . $project->id)
                ->assertMissing('@tutup-proyek-' . $project->id)
                ->assertSeeIn('@lihat-pelamar-proyek-' . $project->id, 'Lihat Pelamar');
        });

        $this->assertSame(ProjectStatus::Closed, $project->refresh()->status);
    }
}
