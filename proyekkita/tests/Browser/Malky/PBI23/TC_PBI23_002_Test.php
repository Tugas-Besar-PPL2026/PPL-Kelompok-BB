<?php

namespace Tests\Browser\Malky\PBI23;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-002 | Read - Isi modal kuota terpenuhi | Positif
 * Modal menampilkan kuota terpenuhi, tiga akibat, dan pilihan alasan
 */
class TC_PBI23_002_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_002_modal_menampilkan_kuota_terpenuhi_akibat_dan_alasan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project, $this->pelamarKuotaPenuh());

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaModalTutup($this->masuk($browser, $umkm), $project)
                ->assertSeeIn('@kuota-tutup-' . $project->id, 'Kuota kandidat sudah terpenuhi')
                ->assertSeeIn('@kuota-tutup-' . $project->id, '2 dari 2 kandidat telah diterima untuk proyek ini.')
                ->assertPresent('[dusk="kuota-tutup-' . $project->id . '"].al.ok')
                ->assertSeeIn('@akibat-tutup-' . $project->id, 'Proyek tidak lagi tampil di Eksplor Proyek dan tidak menerima lamaran baru.')
                ->assertSeeIn('@akibat-tutup-' . $project->id, 'Kesepakatan pekerjaan yang sudah berjalan tidak terpengaruh.')
                ->assertSeeIn('@akibat-tutup-' . $project->id, '1 pelamar yang belum diputuskan akan menerima notifikasi bahwa proyek telah ditutup.')
                ->assertSelectHasOptions('@alasan-tutup-' . $project->id, self::ALASAN);
        });
    }
}
