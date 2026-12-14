<?php

namespace Tests\Browser\Syakirah\PBI40;

use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatDataEvaluasi;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI40_004_Test extends DuskTestCase
{
    use UsesDuskTestDatabase, MembuatDataEvaluasi;

    public function test_konsistensi_rata_rata_dan_jumlah_evaluasi_di_halaman_terkait(): void
    {
        [$kandidat, $profil] = $this->buatKandidat('Maddie Elordi');
        [$umkmUser, $umkmProfil] = $this->buatUmkm('Sweet Crumbs Bakery');

        // Kandidat dinilai UMKM: 5 dan 4 => 4,5
        foreach ([5, 4] as $i => $rating) {
            $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, $rating, "Proyek K{$i}");
        }
        // UMKM dinilai kandidat: 5 dan 5 => 5,0
        foreach ([5, 5] as $i => $rating) {
            $this->buatEvaluasiUntukUmkm($umkmUser, $umkmProfil, $kandidat, $profil, $rating, "Proyek U{$i}");
        }

        $this->browse(function (Browser $browser) use ($kandidat, $umkmUser) {
            // Kandidat hanya melihat angkanya sendiri (4,5), bukan angka UMKM (5,0)
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('Rata-rata penilaian')
                ->assertSee('4,5')
                ->assertSee('dari 2 evaluasi')
                ->assertSee('Proyek K0')
                ->assertSee('Proyek K1');

            // UMKM hanya melihat angkanya sendiri (5,0), bukan angka kandidat (4,5)
            $browser->logout()
                ->loginAs($umkmUser)
                ->visit('/umkm/profil')
                ->pause(1000);

            $this->dumpHalaman($browser); // DEBUG: hapus setelah lolos

            $browser->assertSee('5,0')
                ->assertSee('2 evaluasi')
                ->assertDontSee('4,5');
        });
    }
}