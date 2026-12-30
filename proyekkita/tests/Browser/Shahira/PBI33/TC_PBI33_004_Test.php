<?php

namespace Tests\Browser\Shahira\PBI33;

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
 * TC-PBI33-004 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Berkas dan tautan kosong (A), deskripsi kosong (B), deskripsi 2001 karakter (C).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-004')]
class TC_PBI33_004_Test extends DuskTestCase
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
     * TC-PBI33-004 - Berkas dan tautan kosong (A), deskripsi kosong (B), deskripsi 2001 karakter (C).
     */
    public function test_TC_PBI33_004_validasi_isian_versi_perbaikan(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC004');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-004');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);

            $kasus = [
                [null, 'Sudah diperbaiki.', '@error-berkas', self::MSG_ISI_MINIMAL],
                ['https://figma.com/file/v2', '', '@error-deskripsi', self::MSG_DESKRIPSI_WAJIB],
                ['https://figma.com/file/v2', str_repeat('a', 2001), '@error-deskripsi', self::MSG_DESKRIPSI_MAKS],
            ];
            foreach ($kasus as [$tautan, $deskripsi, $dusk, $pesan]) {
                $this->isiTeks($browser, '@tautan-hasil', (string) $tautan);
                $this->isiFormPenyerahan($browser, null, null, $deskripsi);
                $this->kirimPenyerahan($browser)
                    ->assertSeeIn($dusk, $pesan)
                    ->assertPresent('@catatan-revisi')
                    ->assertSeeIn('@judul-form-penyerahan', 'Kirim Versi Perbaikan · Versi 2');
            }
            $this->assertCount(1, $this->penyerahanDb($id));
        });
    }
}
