<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-011 (Dusk): Pengecekan laporan dari halaman yang sudah usang (dua tab).
 * Halaman tab B masih menampilkan 'Sebelumnya 45%' padahal tab A sudah mengirim 70%;
 * pengiriman 60% dari tab B ditolak karena pembanding dibaca ulang dari server (BR-29-09),
 * bukan dari halaman yang sudah usang. Dua tab diuji sebagai dua jendela Chrome sungguhan
 * (dua Browser Dusk terpisah, login sebagai kandidat yang sama), bukan disimulasikan berurutan.
 */
class TC_PBI29_011_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_011_pembanding_persentase_dibaca_ulang_dari_server(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $tabA, Browser $tabB) use ($candidate, $agreement) {
            // Tab A dan Tab B dibuka bersamaan, masing-masing melihat "Sebelumnya 45%".
            $this->bukaDetailKandidatViaMenu($tabA, $candidate, $agreement)->assertSee('Sebelumnya 45%');
            $this->bukaDetailKandidatViaMenu($tabB, $candidate, $agreement)->assertSee('Sebelumnya 45%');

            // Tab A mengirim lebih dulu dan berhasil.
            $this->kirimProgres($tabA, 70, 'Katalog halaman 1-5 selesai.')
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSee('Sebelumnya 70%')
                ->screenshot('TC_PBI29_011_tab_a_berhasil');

            // Tab B tidak memuat ulang (masih mengira progres terakhir 45%), lalu kirim 60%.
            $tabB->assertSee('Sebelumnya 45%');
            $this->kirimProgres($tabB, 60, 'Menyusun halaman 6-8.')
                ->assertSee('Persentase tidak boleh lebih kecil dari progres sebelumnya (70%).')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->assertSee('Sebelumnya 70%')
                ->screenshot('TC_PBI29_011_tab_b_ditolak');
        });

        $this->assertDatabaseCount('progress_updates', 3);
    }
}
