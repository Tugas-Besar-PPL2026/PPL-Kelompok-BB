<?php

namespace Tests\Browser\Malky\PBI23;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-007 | Update - Status lamaran tetap | Positif
 * Status setiap lamaran tidak berubah setelah proyek ditutup
 */
class TC_PBI23_007_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_007_status_lamaran_tetap_setelah_proyek_ditutup(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $pelamar = $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project, $pelamar) {
            // Langkah 2-3: tutup proyek
            $this->tutupProyek($this->masuk($browser, $umkm), $project, 'Kebutuhan proyek sudah terpenuhi');

            // Langkah 4: Lihat Pelamar pada kartu yang sama
            $browser->clickAndWaitForReload('@lihat-pelamar-proyek-' . $project->id);
            $this->assertStatusPelamar($browser, $pelamar);
        });

        $this->assertSame(4, $project->applications()->count());
    }
}
