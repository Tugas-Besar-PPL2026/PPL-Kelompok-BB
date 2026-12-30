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
 * TC-PBI33-009 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Kesepakatan dibatalkan setelah revisi diminta (A) atau saat halaman terbuka (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-009')]
class TC_PBI33_009_Test extends DuskTestCase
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
     * TC-PBI33-009 - Kesepakatan dibatalkan setelah revisi diminta (A) atau saat halaman terbuka (B).
     */
    public function test_TC_PBI33_009_kesepakatan_dibatalkan_menolak_versi_perbaikan(): void
    {
        $this->browse(function (Browser $browser, Browser $lain) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC009');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC33-009');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['A'], $k['B']]);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['A'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['B'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $this->masukSebagaiKandidat($browser, $kandidat);

            $pesan = self::MSG_STATUS_KESEPAKATAN['cancelled'];
            $isian = [['result_link', 'https://figma.com/file/v2'], ['description', 'Revisi.']];

            $this->batalkanLewatUi($lain, $kandidat, $k['A']['kesepakatan']);
            // Akses URL pemilik langsung: tombol navigasi disembunyikan ketika status tidak aktif.
            $browser->visit($this->urlPenyerahan($k['A']['kesepakatan']))
                ->waitFor('@halaman-penyerahan')
                ->assertSee('Penyerahan Hasil Pekerjaan')
                ->assertSeeIn('@judul-proyek', $k['A']['judul'])
                ->assertMissing('@form-penyerahan')
                ->assertSeeIn('@info-penyerahan', $pesan);
            $this->kirimPenyerahanLangsung($browser, $k['A']['kesepakatan'], $isian)
                ->waitFor('@halaman-penyerahan')
                ->assertSeeIn('.al.bad', $pesan);

            $this->bukaPenyerahanHasil($browser, $k['B']['judul']);
            $this->isiFormPenyerahan($browser, null, 'https://figma.com/file/v2', 'Revisi.');
            $this->batalkanLewatUi($lain, $kandidat, $k['B']['kesepakatan']);
            $this->kirimPenyerahan($browser)->assertSeeIn('.al.bad', $pesan);

            $this->assertCount(1, $this->penyerahanDb($k['A']['kesepakatan']));
            $this->assertCount(1, $this->penyerahanDb($k['B']['kesepakatan']));
        });
    }
}
