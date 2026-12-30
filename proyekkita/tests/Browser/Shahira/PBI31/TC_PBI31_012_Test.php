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
 * TC-PBI31-012 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Berkas 0 byte (A) dan unggahan rusak/terputus (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-012')]
class TC_PBI31_012_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-012 - Berkas 0 byte (A) dan unggahan rusak/terputus (B).
     */
    public function test_TC_PBI31_012_berkas_kosong_dan_unggahan_gagal_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC012');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC31-012');

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);

            // A: 0 byte
            $this->isiFormPenyerahan($browser, $this->berkasUji('kosong.pdf', 'kosong'), null, 'Hasil akhir.')
                ->assertSeeIn('@status-berkas-terpilih', 'Berkas kosong');
            $this->kirimPenyerahan($browser)->assertSeeIn('@error-berkas', self::MSG_KOSONG);

            // B: unggahan gagal di sisi PHP. UPLOAD_ERR_PARTIAL tidak dapat dibuat dari browser; dipakai berkas 31 MB
            // yang melebihi upload_max_filesize server uji (30M) sehingga PHP menandainya gagal (UploadedFile::isValid()
            // = false), jalur kode yang sama dengan unggahan terputus.
            $this->isiFormPenyerahan($browser, $this->berkasUji('katalog.pdf', 'pdf', 31 * self::MB), null, 'Hasil akhir.');
            $this->kirimPenyerahan($browser)->assertSeeIn('@error-berkas', self::MSG_GAGAL_UNGGAH);

            $this->assertCount(0, $this->penyerahanDb($k['Utama']['kesepakatan']));
        });
    }
}
