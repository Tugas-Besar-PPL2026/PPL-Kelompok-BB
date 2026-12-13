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
        [$kandidat, $profil] = $this->buatKandidat('Fajar Pratama');
        [$umkmUser, $umkmProfil] = $this->buatUmkm();

        foreach ([5, 4, 5] as $i => $rating) {
            $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, $rating, "Proyek Evaluasi {$i}");
        }

        $this->browse(function (Browser $browser) use ($kandidat) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat-pengalaman')
                ->waitForText('3 evaluasi')
                ->assertSee('4,7');
        });
    }
}