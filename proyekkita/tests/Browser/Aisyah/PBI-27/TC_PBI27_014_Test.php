<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-014 (Negatif) - Tamu (belum login) tidak dapat mengajukan pembatalan.
 *
 * Expected : Dialihkan ke halaman login (/login). Tidak ada pengajuan tersimpan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-014')]
class TC_PBI27_014_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_014_tamu_dialihkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1: pastikan belum login (cookie sesi dihapus).
            $browser->visit('/');
            $browser->driver->manage()->deleteAllCookies();

            // Langkah 2: buka URL detail kesepakatan.
            $browser->visit("/umkm/kesepakatan/{$id}")->assertPathIs('/login');

            // Langkah 3: (uji HTTP) POST pengajuan memakai token CSRF halaman login.
            $this->kirimPostLewatBrowser($browser, "/umkm/kesepakatan/{$id}/pembatalan", ['alasan_pembatalan' => self::ALASAN_UMKM]);
            $browser->assertPathIs('/login');
            $this->bukti($browser, 'TC_PBI27_014');

            $this->assertCount(0, $this->pengajuan($id), 'Tidak ada pengajuan tersimpan.');
        });
    }
}
