<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-001 (Dusk): Pengecekan pelaporan progres pertama berhasil.
 * Kandidat mengirim laporan progres pertama (20%) dengan catatan valid pada kesepakatan Aktif,
 * lewat form sungguhan di Chrome (login -> menu Kesepakatan & Progres -> kartu kesepakatan -> form).
 */
class TC_PBI29_001_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_001_laporan_progres_pertama_berhasil(): void
    {
        $agreement = $this->makeAgreement();
        $candidate = $this->candidateOf($agreement);
        $note = 'Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.';

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $note) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);
            $this->kirimProgres($browser, 20, $note)
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSeeIn('@riwayat-progres', '1 pembaruan')
                ->assertSeeIn('@progres-terkini-persen', 'Progres terkini 20%')
                ->assertSeeIn('@riwayat-progres', 'Progres 20%')
                ->assertSee('Sebelumnya 20%')
                ->assertSee($note)
                ->screenshot('TC_PBI29_001_laporan_pertama');
        });

        $this->assertDatabaseCount('progress_updates', 1);
        $this->assertDatabaseHas('progress_updates', [
            'agreement_id' => $agreement->id, 'percentage' => 20, 'note' => $note,
        ]);
    }
}
