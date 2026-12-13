<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-010 | Update - Tutup saat kuota belum penuh | Batas
 * Proyek dengan kuota belum terpenuhi tetap bisa ditutup
 */
class TC_PBI23_010_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_010_proyek_dengan_kuota_belum_terpenuhi_tetap_bisa_ditutup(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: periksa kotak kuota
            $this->bukaModalTutup($this->masuk($browser, $umkm), $project)
                ->assertSeeIn('@kuota-tutup-' . $project->id, 'Kuota kandidat belum terpenuhi')
                ->assertSeeIn('@kuota-tutup-' . $project->id, '1 dari 2 kandidat telah diterima untuk proyek ini.')
                ->assertPresent('[dusk="kuota-tutup-' . $project->id . '"].al.warn');

            // Langkah 4: pilih alasan lalu tutup
            $this->pilihAlasan($browser, $project, 'Tidak ada pelamar yang sesuai');
            $this->konfirmasiTutup($browser, $project)
                ->assertSee('Proyek ditutup. 2 pelamar yang belum diputuskan diberi tahu.')
                ->assertSeeIn('@status-proyek-' . $project->id, 'Ditutup');
        });

        $this->assertSame(ProjectStatus::Closed, $project->refresh()->status);
    }
}
