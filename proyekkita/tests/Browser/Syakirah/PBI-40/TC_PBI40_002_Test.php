<?php

namespace Tests\Browser\Syakirah\PBI40;

use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatDataEvaluasi;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI40_002_Test extends DuskTestCase
{
    use UsesDuskTestDatabase, MembuatDataEvaluasi;

    public function test_menampilkan_belum_ada_penilaian_saat_jumlah_evaluasi_nol(): void
    {
        [$kandidat] = $this->buatKandidat();

        $this->browse(function (Browser $browser) use ($kandidat) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat-pengalaman')
                ->pause(1500)
                ->screenshot('pbi40-debug');

            // DEBUG sementara: hapus setelah teks aslinya ketahuan
            dump('URL: ' . $browser->driver->getCurrentURL());
            dump('TEKS: ' . mb_substr(
                $browser->driver->executeScript('return document.body.innerText;'),
                0,
                800
            ));

            $browser->waitForText('Belum ada penilaian')
                ->assertDontSee('NaN');
        });
    }
}