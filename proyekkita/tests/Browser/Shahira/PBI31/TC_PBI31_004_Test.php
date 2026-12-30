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
 * TC-PBI31-004 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Deskripsi kosong (A) atau hanya spasi (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-004')]
class TC_PBI31_004_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-004 - Deskripsi kosong (A) atau hanya spasi (B).
     */
    public function test_TC_PBI31_004_deskripsi_kosong_atau_hanya_spasi_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC004');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC31-004');
            $tautan = 'https://figma.com/file/abc';

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);

            // A: deskripsi kosong
            $this->isiFormPenyerahan($browser, null, $tautan, '');
            $this->kirimPenyerahan($browser)
                ->assertSeeIn('@error-deskripsi', self::MSG_DESKRIPSI_WAJIB)
                ->assertInputValue('@tautan-hasil', $tautan);

            // B: deskripsi 5 spasi
            $this->isiFormPenyerahan($browser, null, $tautan, '     ');
            $this->kirimPenyerahan($browser)
                ->assertSeeIn('@error-deskripsi', self::MSG_DESKRIPSI_WAJIB)
                ->assertInputValue('@tautan-hasil', $tautan);

            $this->assertCount(0, $this->penyerahanDb($k['Utama']['kesepakatan']));
        });
    }
}
