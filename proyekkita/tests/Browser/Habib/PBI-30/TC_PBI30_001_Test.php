<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-001 (Dusk): Pengecekan progres terkini dan ringkasan kesepakatan.
 * UMKM login lewat form sungguhan, masuk lewat menu "Kesepakatan & Progres" -> tab Aktif ->
 * tombol Buka, lalu memeriksa kartu ringkasan dan baris "Progres terkini" pada panel Riwayat
 * Progres Pekerjaan di Chrome.
 * [Acceptance Criteria] AC-30.1 (BR-30-05, BR-30-09).
 */
class TC_PBI30_001_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_001_umkm_melihat_ringkasan_dan_progres_terkini(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $umkm = $this->umkmOf($agreement);
        $project = $agreement->application->project;

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $project) {
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertSee('Aktif')
                ->assertSee($project->title)
                ->assertSee('bersama Fajar Pratama')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->assertSeeIn('@progres-terkini-persen', 'Progres terkini 70%')
                ->assertVisible('@progres-terkini-waktu')
                ->assertSeeIn('@riwayat-progres', 'Progres 70%')
                ->screenshot('TC_PBI30_001_ringkasan');
        });
    }
}
