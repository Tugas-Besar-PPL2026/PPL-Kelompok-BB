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
        [$kandidat, $profil] = $this->buatKandidat();
        [$umkmUser, $umkmProfil] = $this->buatUmkm();

        foreach ([5, 4] as $i => $rating) {
            $this->buatEvaluasiSelesai($umkmUser, $umkmProfil, $kandidat, $profil, $rating, "Proyek Konsistensi {$i}");
        }

        $this->browse(function (Browser $browser) use ($kandidat) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat-pengalaman')
                ->waitForText('2 evaluasi')
                ->assertSee('4,5');

            // TODO: kalau test case di Excel juga mengecek halaman lain
            // (mis. profil kandidat), tambahkan ->visit(...) di sini.
        });
    }
}