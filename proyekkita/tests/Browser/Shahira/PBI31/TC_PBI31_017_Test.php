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
use Tests\Browser\Concerns\PeninjauanHasilE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI31-017 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Sudah ada Versi 1 berstatus Menunggu Tinjauan (A) atau Disetujui (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-017')]
class TC_PBI31_017_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;
    use PeninjauanHasilE2E;

    /**
     * TC-PBI31-017 - Sudah ada Versi 1 berstatus Menunggu Tinjauan (A) atau Disetujui (B).
     */
    public function test_TC_PBI31_017_versi_1_menunggu_tinjauan_atau_disetujui_menolak_penyerahan_baru(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC017');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC31-017');
            $isian = [['result_link', 'https://figma.com/file/v2'], ['description', 'Versi baru.']];

            $this->masukSebagaiKandidat($browser, $kandidat);

            // A: Versi 1 Menunggu Tinjauan (diserahkan lewat UI)
            $this->serahkanVersi1LewatUi($browser, $k['A']['judul'], null, 'https://figma.com/file/v1', 'Versi pertama.');
            $this->bukaPenyerahanHasil($browser, $k['A']['judul'])
                ->assertMissing('@form-penyerahan')
                ->assertSeeIn('@info-penyerahan', self::MSG_SEDANG_DITINJAU);
            $this->kirimPenyerahanLangsung($browser, $k['A']['kesepakatan'], $isian)
                ->waitFor('@halaman-penyerahan')
                ->assertSeeIn('.al.bad', self::MSG_TOLAK_DITINJAU);
            $this->assertCount(1, $this->penyerahanDb($k['A']['kesepakatan']));

            // B: Versi 1 Disetujui
            $this->serahkanVersi1LewatUi($browser, $k['B']['judul'], null, 'https://figma.com/file/v1', 'Versi pertama.');
            $this->keluar($browser);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['B'], 'approve', null, 1);
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['B']['judul'])
                ->assertMissing('@form-penyerahan')
                ->assertSeeIn('@info-penyerahan', self::MSG_DISETUJUI);
            $this->kirimPenyerahanLangsung($browser, $k['B']['kesepakatan'], $isian)
                ->waitFor('@halaman-penyerahan')
                ->assertSeeIn('.al.bad', self::MSG_TOLAK_DISETUJUI);
            $this->assertCount(1, $this->penyerahanDb($k['B']['kesepakatan']));
        });
    }
}
