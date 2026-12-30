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
 * TC-PBI33-012 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Revisi kedua dan Versi 3 sampai batas revisi habis.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-012')]
class TC_PBI33_012_Test extends DuskTestCase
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
     * TC-PBI33-012 - Revisi kedua dan Versi 3 sampai batas revisi habis.
     */
    public function test_TC_PBI33_012_siklus_revisi_kedua_dan_versi_3(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC012');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-012');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiKandidat($browser, $kandidat);

            $catatan2 = 'Harga Robusta belum diperbarui.';
            $this->kirimVersiPerbaikanLewatUi($browser, $k['Utama']['judul'], 2, null, 'https://figma.com/file/v2', 'Warna diperbaiki.');
            $this->keluar($browser);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', $catatan2, 2);

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul'])
                ->assertSeeIn('@kuota-revisi', 'Revisi ke-2 dari batas 2 kali.')
                ->assertSeeIn('@isi-catatan-revisi', $catatan2);
            // Kiriman dari formulir yang masih merujuk permintaan revisi pertama.
            $this->kirimPenyerahanLangsung($browser, $id, [
                ['previous_submission_id', (string) $v1->id],
                ['result_link', 'https://figma.com/file/v2'],
                ['description', 'Warna diperbaiki.'],
            ])->waitFor('@halaman-penyerahan')->assertSeeIn('.al.bad', 'Versi sudah berubah.');
            $this->assertCount(2, $this->penyerahanDb($id));

            $this->kirimVersiPerbaikanLewatUi($browser, $k['Utama']['judul'], 3, null, 'https://figma.com/file/v3', 'Harga Robusta diperbarui.');
            $this->keluar($browser);

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama'])
                ->assertSeeIn('@status-versi-terbaru', 'Versi 3 · Menunggu Tinjauan')
                ->assertSeeIn('@kuota-revisi-umkm', '2 dari 2');
            $this->assertTrue((bool) $browser->script("return document.querySelector('[dusk=\"keputusan-revisi\"]').disabled;")[0]);
            $this->assertCount(3, $this->penyerahanDb($id));
        });
    }
}
