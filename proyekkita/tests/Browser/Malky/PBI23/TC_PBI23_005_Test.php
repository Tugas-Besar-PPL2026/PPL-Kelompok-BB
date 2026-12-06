<?php

namespace Tests\Browser\Malky\PBI23;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-005 | Read - Proyek tertutup di sisi kandidat | Positif
 * Proyek ditutup hilang dari Eksplor dan halaman detail menolak lamaran baru
 */
class TC_PBI23_005_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_005_proyek_ditutup_hilang_dari_eksplor_dan_detail_menolak_lamaran(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $dimas = User::where('email', 'dimas@kandidat.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($umkm, $project, $dimas) {
            // Langkah 2-3: UMKM menutup proyek lalu keluar
            $this->tutupProyek($this->masuk($browser, $umkm), $project, 'Kebutuhan proyek sudah terpenuhi');
            $this->keluar($browser);

            // Langkah 4-5: Dimas mencari proyek di Eksplor Proyek
            $this->masuk($browser, $dimas)
                ->clickLink('Eksplor Proyek')
                ->waitFor('@cari-proyek')
                ->type('@cari-proyek', 'Katalog Digital')
                ->press('@terapkan-filter')
                ->waitFor('@hasil-kosong', 15)
                ->assertSeeIn('@hasil-kosong', 'Tidak ada proyek yang cocok')
                ->assertDontSee(self::JUDUL);

            // Langkah 6: buka Detail Proyek dari Lamaran Saya
            $browser->clickLink('Lamaran Saya')
                ->waitForText('Detail Proyek', 15)
                ->clickLink('Detail Proyek')
                ->waitFor('@syarat-lamaran', 15)
                ->assertSee(self::JUDUL)
                ->assertSeeIn('@syarat-lamaran', self::PESAN_DETAIL_DITUTUP);
        });
    }
}
