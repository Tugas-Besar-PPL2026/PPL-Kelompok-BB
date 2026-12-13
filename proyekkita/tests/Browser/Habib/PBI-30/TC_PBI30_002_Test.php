<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-002 (Dusk): Pengecekan riwayat progres.
 * Riwayat menampilkan semua laporan, terbaru di atas, lengkap dengan persentase, waktu, dan catatan.
 * [Acceptance Criteria] AC-30.2 (BR-30-06).
 */
class TC_PBI30_002_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_002_riwayat_terurut_lengkap(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser = $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement);

            $urutan = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 70%', 'Progres 45%', 'Progres 20%'], $urutan);

            $browser->assertSeeIn('@riwayat-progres', '3 pembaruan')
                ->assertSeeIn('@riwayat-progres', 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.')
                ->assertSeeIn('@riwayat-progres', 'Revisi palet warna label sesuai arahan. Mockup kemasan Arabika Gayo dan Robusta Temanggung selesai.')
                ->assertSeeIn('@riwayat-progres', 'Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.')
                ->screenshot('TC_PBI30_002_riwayat');
        });
    }
}
