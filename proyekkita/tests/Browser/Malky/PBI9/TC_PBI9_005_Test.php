<?php

namespace Tests\Browser\Malky\PBI9;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI9-005 | Exception - Kolom wajib kosong | Negatif
 * Semua kolom wajib dikosongkan lalu disimpan
 */
class TC_PBI9_005_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi9_005_semua_kolom_wajib_kosong_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->bukaFormBuatProyek($this->masuk($browser, $umkm))->clear('quota');
            $this->simpanDraf($browser)
                ->waitForText('Judul proyek wajib diisi.', 15)
                ->assertPathIs('/umkm/proyek/buat');

            foreach ([
                'Kategori wajib diisi.',
                'Keterampilan wajib diisi.',
                'Deskripsi pekerjaan wajib diisi.',
                'Hasil yang diharapkan wajib diisi.',
                'Tenggat lamaran wajib diisi.',
                'Target penyelesaian wajib diisi.',
                'Kuota kandidat wajib diisi.',
                'Total kompensasi wajib diisi.',
            ] as $pesan) {
                $browser->assertSee($pesan);
            }
        });

        $this->assertSame(0, Project::count());
    }
}
