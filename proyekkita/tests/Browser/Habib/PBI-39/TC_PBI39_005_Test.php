<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-005 (Dusk): Pengecekan keadaan kosong.
 * Kandidat tanpa proyek selesai melihat pesan kosong dan tautan ke Kesepakatan & Progres.
 * [Acceptance Criteria] AC-39.3 (BR-39-09).
 */
class TC_PBI39_005_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_005_keadaan_kosong_dengan_tautan(): void
    {
        $candidate = $this->makeCandidate();

        $this->browse(function (Browser $browser) use ($candidate) {
            $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSeeIn('@nilai-proyek-selesai', '0')
                ->assertSee('Belum ada proyek yang selesai.')
                ->assertSee('Riwayat akan muncul setelah proyek Anda selesai.')
                ->assertVisible('@ke-kesepakatan-progres')
                ->screenshot('TC_PBI39_005_keadaan_kosong')
                ->waitForReload(fn (Browser $b) => $b->click('@ke-kesepakatan-progres'), 20)
                ->assertPathIs('/kandidat/kesepakatan')
                ->screenshot('TC_PBI39_005_ke_kesepakatan_progres');
        });
    }
}
