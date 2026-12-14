<?php

namespace Tests\Browser\Syakirah\PBI40;

use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatDataEvaluasi;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI40_001_Test extends DuskTestCase
{
    use UsesDuskTestDatabase, MembuatDataEvaluasi;

    public function test_menampilkan_rata_rata_rating_satu_desimal_dan_jumlah_evaluasi(): void
    {
        [$kandidat, $profil] = $this->buatKandidat('Maddie Elordi');
        $this->buatRiwayatMockup($kandidat, $profil); // kandidat: 5,5,4,5 => 4,8 dari 4 evaluasi

        [$umkmUser, $umkmProfil] = $this->buatUmkm('Sweet Crumbs Bakery');
        foreach ([5, 4, 5] as $i => $rating) { // UMKM: 4,7 dari 3 evaluasi
            $this->buatEvaluasiUntukUmkm($umkmUser, $umkmProfil, $kandidat, $profil, $rating, "Proyek UMKM {$i}");
        }

        $this->browse(function (Browser $browser) use ($kandidat, $umkmUser) {
            // Sisi kandidat
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('Rata-rata penilaian')
                ->assertSee('4,8')
                ->assertSee('dari 4 evaluasi');

            // Sisi UMKM
            $browser->logout()
                ->loginAs($umkmUser)
                ->visit('/umkm/profil')
                ->pause(1000);

            $this->dumpHalaman($browser); // DEBUG: hapus setelah lolos

            $browser->assertSee('4,7')
                ->assertSee('3 evaluasi');
        });
    }
}