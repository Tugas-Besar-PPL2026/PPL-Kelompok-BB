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
        $this->buatRiwayatMockup($kandidat, $profil);

        $this->browse(function (Browser $browser) use ($kandidat) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->pause(1000);

            $this->dumpHalaman($browser); // DEBUG: hapus setelah lolos

            $browser->waitForText('Riwayat Pengalaman Kerja')
                ->assertSee('Maddie Elordi')
                ->assertSee('Rata-rata penilaian')
                ->assertSee('4,8')
                ->assertSee('4 evaluasi')
                ->assertSee('Redesain Katalog Digital & Label Kemasan')
                ->assertSee('Kopi Nusantara')
                ->assertSee('Desain Kemasan Keripik Tempe')
                ->assertSee('Dapur Mak Ijah')
                ->assertSee('Feed Instagram Promo Kemerdekaan')
                ->assertSee('Kedai Seduh Nusa')
                ->assertSee('Logo dan Kartu Nama Usaha')
                ->assertSee('Rajut Mama Ani')
                ->assertSee('Desain rapi dan file siap cetak');
        });
    }
}