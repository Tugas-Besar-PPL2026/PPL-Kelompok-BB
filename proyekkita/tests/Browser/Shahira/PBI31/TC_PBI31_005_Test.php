<?php

namespace Tests\Browser\Shahira\PBI31;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\AlurE2EPenyerahan;
use Tests\Browser\Concerns\JedaDemonstrasiE2E;
use Tests\Browser\Concerns\BerkasUjiPenyerahanE2E;
use Tests\Browser\Concerns\DataDefaultPbi16E2E;
use Tests\Browser\Concerns\MenjagaDatabaseE2E;
use Tests\Browser\Concerns\PersiapanLamaranE2E;
use Tests\Browser\Concerns\PersiapanPenyerahanE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI31-005 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Spasi tepi dibuang (A) dan deskripsi multibyte dihitung per karakter (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-005')]
class TC_PBI31_005_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-005 - Spasi tepi dibuang (A) dan deskripsi multibyte dihitung per karakter (B).
     */
    public function test_TC_PBI31_005_spasi_tepi_dibuang_dan_multibyte_dihitung_per_karakter(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC005');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B1' => [], 'B2' => []], 'TC31-005');
            $tautan = 'https://figma.com/file/abc';

            $this->masukSebagaiKandidat($browser, $kandidat);

            // A: spasi tepi dibuang
            $this->bukaPenyerahanHasil($browser, $k['A']['judul']);
            $this->isiFormPenyerahan($browser, null, $tautan, '   Katalog final   ');
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1)->assertSeeIn('@deskripsi-versi-1', 'Katalog final');
            $this->assertSame('Katalog final', $this->penyerahanDb($k['A']['kesepakatan'])[0]->description);

            // B1: 2000 emoji (8000 byte) diterima
            $this->bukaPenyerahanHasil($browser, $k['B1']['judul']);
            $this->isiFormPenyerahan($browser, null, $tautan, str_repeat('😀', 2000))
                ->assertSeeIn('@hitung-deskripsi', '2000/2000');
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1);
            $this->assertSame(2000, mb_strlen($this->penyerahanDb($k['B1']['kesepakatan'])[0]->description));

            // B2: 2001 karakter Katakana ditolak
            $this->bukaPenyerahanHasil($browser, $k['B2']['judul']);
            $this->isiFormPenyerahan($browser, null, $tautan, str_repeat('ア', 2001));
            $this->kirimPenyerahan($browser)->assertSeeIn('@error-deskripsi', self::MSG_DESKRIPSI_MAKS);
            $this->assertCount(0, $this->penyerahanDb($k['B2']['kesepakatan']));
        });
    }
}
