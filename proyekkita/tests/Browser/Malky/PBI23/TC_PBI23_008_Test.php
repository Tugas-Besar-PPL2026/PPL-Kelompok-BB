<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-008 | Exception - Batal menutup | Negatif
 * Batal dan ikon silang menutup modal tanpa perubahan
 */
class TC_PBI23_008_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_008_batal_dan_ikon_silang_menutup_modal_tanpa_perubahan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: pilih alasan lalu Batal
            $this->bukaModalTutup($this->masuk($browser, $umkm), $project);
            $this->pilihAlasan($browser, $project, 'Proyek dibatalkan oleh UMKM')
                ->click('@batal-tutup-' . $project->id)
                ->waitUntilMissing('@modal-tutup-' . $project->id);
            $this->assertTidakBerubah($browser, $project);

            // Langkah 4: buka lagi lalu ikon silang
            $browser->click('@tutup-proyek-' . $project->id)
                ->waitFor('@modal-tutup-' . $project->id)
                ->click('@silang-tutup-' . $project->id)
                ->waitUntilMissing('@modal-tutup-' . $project->id);
            $this->assertTidakBerubah($browser, $project);
        });

        $this->assertSame(ProjectStatus::Published, $project->refresh()->status);
        $this->assertSame(0, Notification::where('related_type', Project::class)->where('related_id', $project->id)->count());
    }

    private function assertTidakBerubah(Browser $browser, Project $project): void
    {
        $browser->assertPathIs('/umkm/proyek')
            ->assertDontSee('Proyek ditutup.')
            ->assertSeeIn('@status-proyek-' . $project->id, 'Dipublikasikan')
            ->assertVisible('@tutup-proyek-' . $project->id);
    }
}
