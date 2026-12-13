<?php

namespace Tests\Browser\Syakirah\PBI40;

use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatDataEvaluasi;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI40_003_Test extends DuskTestCase
{
    use UsesDuskTestDatabase, MembuatDataEvaluasi;

    public function test_pembaruan_otomatis_rata_rata_saat_evaluasi_baru_masuk(): void
    {
        [$kandidat, $profil] = $this->buatKandidat('Maddie Elordi');
        [$umkmUser, $umkmProfil] = $this->buatUmkm('Sweet Crumbs Bakery');

        $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, 4, 'Proyek K1');
        $this->buatEvaluasiUntukUmkm($umkmUser, $umkmProfil, $kandidat, $profil, 4, 'Proyek U1');

        $this->browse(function (Browser $browser) use ($kandidat, $profil, $umkmUser, $umkmProfil) {
            // Sebelum evaluasi baru: kandidat 4,0 (1 evaluasi)
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('Rata-rata penilaian')
                ->assertSee('4,0')
                ->assertSee('dari 1 evaluasi');

            // Sebelum evaluasi baru: UMKM 4,0 (1 evaluasi)
            $browser->logout()
                ->loginAs($umkmUser)
                ->visit('/umkm/profil')
                ->pause(1000);

            $this->dumpHalaman($browser); // DEBUG: hapus setelah lolos

            $browser->assertSee('4,0')->assertSee('1 evaluasi');

            // Evaluasi baru masuk untuk keduanya (rating 5)
            $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, 5, 'Proyek K2');
            $this->buatEvaluasiUntukUmkm($umkmUser, $umkmProfil, $kandidat, $profil, 5, 'Proyek U2');

            // UMKM berubah jadi 4,5 (2 evaluasi)
            $browser->refresh()->pause(1000);
            $browser->assertSee('4,5')->assertSee('2 evaluasi');

            // Kandidat berubah jadi 4,5 (2 evaluasi)
            $browser->logout()
                ->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('dari 2 evaluasi')
                ->assertSee('4,5');
        });
    }
}