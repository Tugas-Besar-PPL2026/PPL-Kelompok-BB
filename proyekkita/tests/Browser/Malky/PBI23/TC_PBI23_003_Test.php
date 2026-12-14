<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-003 | Exception - Alasan belum dipilih | Negatif
 * Tombol Tutup Proyek di modal nonaktif sampai alasan dipilih
 */
class TC_PBI23_003_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_003_tombol_tutup_di_modal_nonaktif_sampai_alasan_dipilih(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: alasan belum dipilih
            $this->bukaModalTutup($this->masuk($browser, $umkm), $project)
                ->assertButtonDisabled('@konfirmasi-tutup-' . $project->id);

            // Langkah 4: pilih alasan
            $this->pilihAlasan($browser, $project, 'Kuota kandidat sudah terpenuhi')
                ->assertButtonEnabled('@konfirmasi-tutup-' . $project->id);
        });

        $this->assertSame(ProjectStatus::Published, $project->refresh()->status);
    }
}
