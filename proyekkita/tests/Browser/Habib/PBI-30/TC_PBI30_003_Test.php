<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-003 (Dusk): Pengecekan laporan baru dan keamanan tampilan.
 * Laporan baru dari kandidat tampil ke UMKM setelah halaman dimuat ulang; catatan berisi skrip
 * tampil sebagai teks mentah di layar, bukan sebagai tag HTML aktif.
 * [Acceptance Criteria] AC-30.1, AC-30.6 (BR-30-10, BR-30-11).
 *
 * Catatan: laporan baru dibuat lewat model (bukan form PBI-29 di browser kedua) karena alur
 * kirim laporan sendiri sudah diuji di TC-PBI29-xxx; fokus di sini adalah tampilan sisi UMKM.
 */
class TC_PBI30_003_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_003_laporan_baru_tampil_dan_catatan_di_escape(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser = $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertSeeIn('@riwayat-progres', 'Progres 70%')
                ->assertSeeIn('@riwayat-progres', '3 pembaruan');

            $agreement->progressUpdates()->create([
                'percentage' => 85,
                'note' => '<script>alert(1)</script>',
            ]);

            $browser->refresh()
                ->waitFor('@riwayat-progres')
                ->assertSeeIn('@riwayat-progres', '4 pembaruan')
                ->assertSeeIn('@riwayat-progres', 'Progres 85%')
                ->screenshot('TC_PBI30_003_laporan_baru');

            // BR-30-11: catatan tampil sebagai teks mentah (escaped), bukan tag <script> aktif.
            $htmlCatatan = $browser->driver->executeScript(
                "return document.querySelector('[dusk=\"catatan-laporan-1\"]').innerHTML;"
            );
            $this->assertStringContainsString('&lt;script&gt;', $htmlCatatan, 'Catatan harus di-escape sebagai teks, bukan tag HTML mentah.');
            $this->assertStringNotContainsString('<script>alert(1)</script>', $htmlCatatan);

            $browser->assertSee('<script>alert(1)</script>');
        });
    }
}
