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
 * TC-PBI31-011 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Tautan skema berbahaya/non-http (A) dan batas panjang 255 vs 256 karakter (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-011')]
class TC_PBI31_011_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-011 - Tautan skema berbahaya/non-http (A) dan batas panjang 255 vs 256 karakter (B).
     */
    public function test_TC_PBI31_011_tautan_skema_berbahaya_dan_batas_255_karakter(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC011');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC31-011');

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['A']['judul']);

            foreach (['javascript:alert(1)', 'ftp://files.kopi.id/katalog.zip'] as $tautan) {
                $this->isiFormPenyerahan($browser, null, $tautan, 'Hasil akhir.');
                $this->kirimPenyerahan($browser)->assertSeeIn('@error-tautan', self::MSG_TAUTAN_TIDAK_VALID);
                $this->assertTidakAdaDialogAlert($browser);
            }

            // B1: 256 karakter ditolak
            $this->isiFormPenyerahan($browser, null, 'https://a.id/'.str_repeat('a', 243), 'Hasil akhir.');
            $this->kirimPenyerahan($browser)->assertSeeIn('@error-tautan', self::MSG_TAUTAN_MAKS);
            $this->assertCount(0, $this->penyerahanDb($k['A']['kesepakatan']));

            // B2: 255 karakter diterima
            $tautan255 = 'https://a.id/'.str_repeat('a', 242);
            $this->assertSame(255, strlen($tautan255));
            $this->bukaPenyerahanHasil($browser, $k['B']['judul']);
            $this->isiFormPenyerahan($browser, null, $tautan255, 'Hasil akhir.');
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1);
            $this->assertSame($tautan255, $this->penyerahanDb($k['B']['kesepakatan'])[0]->result_link);
        });
    }
}
