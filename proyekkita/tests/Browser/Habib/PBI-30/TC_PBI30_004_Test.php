<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-004 (Dusk): Pengecekan keadaan kosong riwayat progres.
 * Kesepakatan Aktif tanpa laporan progres menampilkan pesan kosong, tanpa error.
 * [Acceptance Criteria] AC-30.2 (BR-30-05, BR-30-08).
 *
 * Catatan: pesan kosong di excel adalah "Belum ada laporan progres dari kandidat.", sedangkan
 * teks yang benar-benar dirender kandidat/kesepakatan/_riwayat-progres.blade.php adalah
 * "Belum ada pembaruan progres." Tes ini memeriksa teks yang sungguh tampil di layar.
 */
class TC_PBI30_004_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_004_riwayat_kosong_tanpa_laporan(): void
    {
        $agreement = $this->makeAgreement();
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertSeeIn('@riwayat-progres', '0 pembaruan')
                ->assertSeeIn('@riwayat-progres', 'Belum ada pembaruan progres.')
                ->screenshot('TC_PBI30_004_riwayat_kosong');
        });
    }
}
