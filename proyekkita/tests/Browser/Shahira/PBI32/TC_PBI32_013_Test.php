<?php

namespace Tests\Browser\Shahira\PBI32;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\AlurE2EPenyerahan;
use Tests\Browser\Concerns\JedaDemonstrasiE2E;
use Tests\Browser\Concerns\BerkasUjiPenyerahanE2E;
use Tests\Browser\Concerns\DataDefaultPbi16E2E;
use Tests\Browser\Concerns\MenjagaDatabaseE2E;
use Tests\Browser\Concerns\PeninjauanHasilE2E;
use Tests\Browser\Concerns\PersiapanLamaranE2E;
use Tests\Browser\Concerns\PersiapanPenyerahanE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI32-013 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - UMKM pemilik proyek membuka berkas PDF dan ZIP serta tautan hasil.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-013')]
class TC_PBI32_013_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PeninjauanHasilE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI32-013 - UMKM pemilik proyek membuka berkas PDF dan ZIP serta tautan hasil.
     */
    public function test_TC_PBI32_013_umkm_membuka_berkas_pdf_zip_dan_tautan(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC013');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => [], 'B' => []], 'TC32-013');

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->serahkanVersi1LewatUi($browser, $k['Utama']['judul'], $this->berkasUji('katalog_v1.pdf', 'pdf'), 'https://figma.com/file/katalog-v1', 'Versi pertama.');
            $this->serahkanVersi1LewatUi($browser, $k['B']['judul'], $this->berkasUji('label_kemasan_3sku_v1.zip', 'zip'), null, 'Versi pertama.');
            $this->keluar($browser);

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama'])
                ->assertAttribute('@buka-tautan-terbaru', 'href', 'https://figma.com/file/katalog-v1')
                ->assertAttribute('@buka-tautan-terbaru', 'target', '_blank');
            $pdf = $this->ambilLewatBrowser($browser, (string) $browser->attribute('@unduh-berkas-terbaru', 'href'));
            $this->assertSame(200, $pdf['status']);
            $this->assertStringStartsWith('inline', $pdf['disposition']);
            $this->assertSame('nosniff', $pdf['nosniff']);
            $this->assertStringContainsString('application/pdf', $pdf['type']);

            $this->bukaTinjauHasil($browser, $k['B']);
            $zip = $this->ambilLewatBrowser($browser, (string) $browser->attribute('@unduh-berkas-terbaru', 'href'));
            $this->assertSame(200, $zip['status']);
            $this->assertStringStartsWith('attachment', $zip['disposition']);
            $this->assertSame('nosniff', $zip['nosniff']);
        });
    }
}
