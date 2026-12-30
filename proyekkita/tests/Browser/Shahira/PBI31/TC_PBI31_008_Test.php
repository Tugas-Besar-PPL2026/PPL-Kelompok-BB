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
 * TC-PBI31-008 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Ukuran berkas tepat 25 MB (A) dan 25 MB + 1 KB (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-008')]
class TC_PBI31_008_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-008 - Ukuran berkas tepat 25 MB (A) dan 25 MB + 1 KB (B).
     */
    public function test_TC_PBI31_008_ukuran_berkas_25mb_diterima_dan_lebih_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC008');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC31-008');

            $this->masukSebagaiKandidat($browser, $kandidat);

            // A: 26.214.400 byte (25.600 KB)
            $this->bukaPenyerahanHasil($browser, $k['A']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('besar.zip', 'zip', 25 * self::MB), null, 'Aset lengkap.');
            $this->gantiNamaBerkasTerpilih($browser, str_repeat('a', 248).'.zip');
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1);
            $path = $this->penyerahanDb($k['A']['kesepakatan'])[0]->file_path;
            $this->assertLessThanOrEqual(255, strlen($path));
            $this->assertStringEndsWith('.zip', $path);

            // B: 25.601 KB
            $this->bukaPenyerahanHasil($browser, $k['B']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('besar.zip', 'zip', 25 * self::MB + 1024), null, 'Aset lengkap.')
                ->assertSeeIn('@status-berkas-terpilih', 'Melebihi 25 MB');
            $this->kirimPenyerahan($browser)->assertSeeIn('@error-berkas', self::MSG_UKURAN);

            $this->assertCount(1, $this->penyerahanDb($k['A']['kesepakatan']));
            $this->assertCount(0, $this->penyerahanDb($k['B']['kesepakatan']));
            $this->assertSame([], $this->berkasPenyerahanDisk($k['B']['kesepakatan']));
        });
    }
}
