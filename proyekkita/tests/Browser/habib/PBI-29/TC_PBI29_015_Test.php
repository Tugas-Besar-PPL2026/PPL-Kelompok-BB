<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-015 (Dusk): Pengecekan isi dan urutan Riwayat Progres.
 * Riwayat Progres menampilkan entri terbaru di atas lengkap dengan persentase, waktu (WIB),
 * catatan, dan jumlah pembaruan; bertambah setelah laporan baru dan tetap benar setelah muat ulang.
 */
class TC_PBI29_015_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_015_riwayat_progres_terurut_terbaru_di_atas(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement)
                ->assertSeeIn('@riwayat-progres', '2 pembaruan')
                ->assertSee('Revisi palet warna label sesuai arahan. Mockup kemasan Arabika Gayo dan Robusta Temanggung selesai.')
                ->assertSee('Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.')
                ->assertVisible('@waktu-laporan-1');

            $urutanSebelum = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 45%', 'Progres 20%'], $urutanSebelum);

            $this->kirimProgres($browser, 60, 'Katalog halaman 6-8 dalam pengerjaan.')
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->screenshot('TC_PBI29_015_riwayat_bertambah');

            // Muat ulang halaman: urutan dan jumlah tetap benar.
            $browser->refresh()
                ->waitFor('@riwayat-progres')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan');

            $urutanSesudah = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 60%', 'Progres 45%', 'Progres 20%'], $urutanSesudah);
        });
    }
}
