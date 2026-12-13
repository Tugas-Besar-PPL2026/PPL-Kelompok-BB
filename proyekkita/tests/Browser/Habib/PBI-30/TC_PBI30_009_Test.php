<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-009 (Dusk): Pengecekan hak akses halaman Pantau Progres.
 * Kandidat, Admin, dan tamu tidak dapat membuka halaman progres UMKM: masing-masing dicoba
 * di Chrome sungguhan lewat sesi browser yang terpisah (bukan request HTTP di terminal).
 * [Acceptance Criteria] AC-30.5 (BR-30-01).
 */
class TC_PBI30_009_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_009_kandidat_admin_tamu_ditolak(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $kandidat = $this->candidateOf($agreement);
        $admin = $this->makeAdmin();
        $url = route('umkm.kesepakatan.show', $agreement);

        // Tamu diperiksa dulu, sebelum loginAs() pada blok lain: sesi/cookie browser Dusk
        // bertahan antar panggilan browse() dalam satu test, jadi urutan ini penting agar
        // pemeriksaan "tamu" benar-benar belum login.
        $this->browse(function (Browser $browser) use ($url) {
            $browser->visit($url)
                ->waitForLocation('/login')
                ->assertPathIs('/login')
                ->screenshot('TC_PBI30_009_tamu_ke_login');
        });

        $this->browse(function (Browser $browser) use ($kandidat, $url) {
            $browser->loginAs($kandidat)
                ->visit($url)
                ->assertSee('403')
                ->screenshot('TC_PBI30_009_kandidat_ditolak');
        });

        $this->browse(function (Browser $browser) use ($admin, $url) {
            $browser->loginAs($admin)
                ->visit($url)
                ->assertSee('403')
                ->screenshot('TC_PBI30_009_admin_ditolak');
        });
    }
}
