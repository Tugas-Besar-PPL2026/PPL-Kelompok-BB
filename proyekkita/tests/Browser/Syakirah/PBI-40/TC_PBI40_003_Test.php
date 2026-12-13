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
        [$umkmUser, $umkmProfil] = $this->buatUmkm();

        $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, 4, 'Proyek Pertama');

        $this->browse(function (Browser $browser) use ($kandidat, $profil, $umkmUser, $umkmProfil) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('Rata-rata penilaian')
                ->assertSee('4,0')
                ->assertSee('dari 1 evaluasi');

            $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, 5, 'Proyek Kedua');

            $browser->refresh()
                ->waitForText('dari 2 evaluasi')
                ->assertSee('4,5');
        });
    }
}