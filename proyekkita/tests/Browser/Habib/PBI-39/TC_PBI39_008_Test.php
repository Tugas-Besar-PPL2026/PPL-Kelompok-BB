<?php

namespace Tests\Browser\habib\PBI39;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-008 (Dusk): Pengecekan hak akses halaman Riwayat Pengalaman Kerja.
 * UMKM, Admin, dan tamu tidak dapat membuka halaman Riwayat Pengalaman Kerja kandidat.
 * [Acceptance Criteria] AC-39.5 (BR-39-01).
 */
class TC_PBI39_008_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_008_umkm_admin_tamu_ditolak(): void
    {
        $umkm = $this->makeUmkm();
        $admin = $this->makeAdmin();
        $url = route('kandidat.riwayat.index');

        // Tamu diperiksa dulu, sebelum loginAs() pada blok lain: sesi/cookie browser Dusk
        // bertahan antar panggilan browse() dalam satu test, jadi urutan ini penting agar
        // pemeriksaan "tamu" benar-benar belum login (sama seperti TC-PBI30-009).
        $this->browse(function (Browser $browser) use ($url) {
            $browser->visit($url)
                ->waitForLocation('/login')
                ->assertPathIs('/login')
                ->screenshot('TC_PBI39_008_tamu_ke_login');
        });

        $this->browse(function (Browser $browser) use ($umkm, $url) {
            $browser->loginAs($umkm)
                ->visit($url)
                ->assertSee('403')
                ->screenshot('TC_PBI39_008_umkm_ditolak');
        });

        $this->browse(function (Browser $browser) use ($admin, $url) {
            $browser->loginAs($admin)
                ->visit($url)
                ->assertSee('403')
                ->screenshot('TC_PBI39_008_admin_ditolak');
        });
    }
}
