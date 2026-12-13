<?php

namespace Tests\Browser\Aisyah\PBI41;

use App\Models\Notification;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-011 (Negatif) - Tamu dan ID notifikasi tidak ada.
 *
 * Input    : tanpa login membuka /notifikasi; login kandidat lalu membuka /notifikasi/999999/buka
 *            (bila ID 999999 kebetulan ada, dipakai ID terbesar + 999999).
 * Expected : Tamu dialihkan ke halaman login (/login). ID yang tidak ada menghasilkan 404.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-011')]
class TC_PBI41_011_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_011_tamu_ke_login_dan_id_tidak_ada_404(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $tidakAda = Notification::query()->whereKey(999999)->exists()
                ? (int) Notification::query()->max('id') + 999999
                : 999999;

            // Langkah 1: pastikan belum login, buka /notifikasi.
            $browser->visit('/');
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit('/notifikasi')
                ->waitForLocation('/login', 20)
                ->assertPathIs('/login');
            $this->bukti($browser, 'TC_PBI41_011_tamu');

            // Langkah 2: login kandidat, buka /notifikasi/{id tidak ada}/buka.
            $this->masuk($browser, $kandidat);
            $browser->visit("/notifikasi/{$tidakAda}/buka")
                ->assertSee('404');
            $this->bukti($browser, 'TC_PBI41_011_404');
        });
    }
}
