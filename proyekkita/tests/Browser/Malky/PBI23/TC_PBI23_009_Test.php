<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-009 | Exception - Tutup dari dua jendela | Negatif
 * Proyek yang sudah ditutup di jendela lain tidak bisa ditutup lagi
 */
class TC_PBI23_009_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_009_proyek_yang_sudah_ditutup_di_jendela_lain_tidak_bisa_ditutup_lagi(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $alasan = 'Kebutuhan proyek sudah terpenuhi';

        $this->browse(function (Browser $pertama, Browser $kedua) use ($umkm, $project, $alasan) {
            // Langkah 1: dua jendela masuk sebagai Rina dan membuka modal Tutup Proyek
            $this->bukaModalTutup($this->masuk($pertama, $umkm), $project);
            $this->bukaModalTutup($this->masuk($kedua, $umkm), $project);

            // Langkah 2: jendela pertama menutup proyek
            $this->pilihAlasan($pertama, $project, $alasan);
            $this->konfirmasiTutup($pertama, $project)
                ->assertSee('Proyek ditutup. 2 pelamar yang belum diputuskan diberi tahu.');

            // Langkah 3: jendela kedua mencoba menutup lagi
            $this->pilihAlasan($kedua, $project, $alasan);
            $this->konfirmasiTutup($kedua, $project)
                ->assertSee(self::PESAN_SUDAH_DITUTUP)
                ->assertSeeIn('@status-proyek-' . $project->id, 'Ditutup');
        });

        $this->assertSame(ProjectStatus::Closed, $project->refresh()->status);
        // Notifikasi tetap satu per pelamar yang belum diputuskan (Dimas dan Salsa)
        $this->assertSame(2, Notification::where('related_type', Project::class)->where('related_id', $project->id)->count());
    }
}
