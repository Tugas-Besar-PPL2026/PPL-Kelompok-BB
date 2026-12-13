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
        [$kandidat] = $this->buatKandidat('Maddie Elordi');

        $this->browse(function (Browser $browser) use ($kandidat) {
            $browser->loginAs($kandidat)
                ->visit('/kandidat/riwayat')
                ->waitForText('Riwayat Pengalaman Kerja');

            $this->dumpHalaman($browser); // DEBUG: hapus setelah lolos

            $browser->assertSee('Belum ada penilaian')
                ->assertDontSee('NaN');
        });
    }
}