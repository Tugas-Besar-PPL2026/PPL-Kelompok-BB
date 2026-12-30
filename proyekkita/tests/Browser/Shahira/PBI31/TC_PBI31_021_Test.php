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
 * TC-PBI31-021 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Riwayat kosong dan beberapa versi dengan catatan UMKM (A); riwayat baca saja, versi tidak dapat diubah/dihapus (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-021')]
class TC_PBI31_021_Test extends DuskTestCase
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
     * TC-PBI31-021 - Riwayat kosong dan beberapa versi dengan catatan UMKM (A); riwayat baca saja, versi tidak dapat diubah/dihapus (B).
     */
    public function test_TC_PBI31_021_riwayat_versi_urut_dengan_catatan_dan_baca_saja(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC021');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => [], 'C' => []], 'TC31-021');

            $this->masukSebagaiKandidat($browser, $kandidat);

            // A(i): riwayat kosong
            $this->bukaPenyerahanHasil($browser, $k['A']['judul'])
                ->assertSeeIn('@riwayat-kosong', 'Belum ada hasil pekerjaan yang diserahkan.');

            // A(ii): Versi 1 lewat UI, lalu revisi (PBI-32) dan Versi 2 (PBI-33) lewat UI
            $this->serahkanVersi1LewatUi($browser, $k['B']['judul'], null, 'https://figma.com/file/v1', 'Versi pertama.');
            $this->keluar($browser);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['B'], 'revision', 'Warna label terlalu gelap', 1);
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->kirimVersiPerbaikanLewatUi($browser, $k['B']['judul'], 2, null, 'https://figma.com/file/v2', 'Warna label diperbaiki.');
            $rows = $this->penyerahanDb($k['B']['kesepakatan']);

            $this->bukaPenyerahanHasil($browser, $k['B']['judul'])
                ->assertSeeIn('@status-versi-2', 'Menunggu Tinjauan')
                ->assertSeeIn('@status-versi-1', 'Perlu Revisi')
                ->assertSeeIn('@waktu-versi-1', $this->waktuVersiDiharapkan($rows[0]->submitted_at))
                ->assertSeeIn('@catatan-versi-1', 'Catatan UMKM: Warna label terlalu gelap')
                ->assertMissing('@riwayat-kosong');
            $urutan = $browser->script(
                "return [...document.querySelectorAll('[dusk=\"riwayat-versi\"] [dusk]')].map(e => e.getAttribute('dusk')).filter(d => /^versi-\\d+$/.test(d));"
            )[0];
            $this->assertSame(['versi-2', 'versi-1'], $urutan, 'Versi terbaru harus di atas.');

            // B: kesepakatan Selesai dengan Versi 1 Disetujui -> baca saja
            $this->serahkanVersi1LewatUi($browser, $k['C']['judul'], null, 'https://figma.com/file/final', 'Versi final.');
            $vc = $this->penyerahanDb($k['C']['kesepakatan'])[0];
            $this->keluar($browser);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['C'], 'approve', null, 1);
            $ujiSelesai = $this->buktiTerminTersedia();
            if ($ujiSelesai) {
                $this->selesaikanLewatUi($browser, $kandidat, $k['C']['kesepakatan']);
            }
            $this->masukSebagaiKandidat($browser, $kandidat);
            $sebelum = (array) $this->penyerahanDb($k['C']['kesepakatan'])[0];

            $this->bukaPenyerahanHasil($browser, $k['C']['judul'])
                ->assertMissing('@form-penyerahan')
                ->assertSeeIn('@status-versi-1', 'Disetujui');
            $this->assertSame(0, (int) $browser->script(
                "return document.querySelectorAll('[dusk=\"riwayat-versi\"] button, [dusk=\"riwayat-versi\"] form').length;"
            )[0], 'Riwayat Versi tidak boleh memiliki tombol ubah/hapus.');

            $url = $this->urlPenyerahan($k['C']['kesepakatan']).'/'.$vc->id;
            foreach (['PUT', 'DELETE'] as $metode) {
                $this->bukaPenyerahanHasil($browser, $k['C']['judul']);
                $this->kirimFormManipulasi($browser, $metode, $url, [['description', 'Diubah.']]);
                $this->assertHalamanGalat404Atau405($browser);

                // Request PUT/DELETE yang ditolak meninggalkan browser di halaman 404/405.
                // Pulihkan halaman aplikasi sebelum iterasi berikutnya membuka navigasi.
                $browser->visit($this->urlPenyerahan($k['C']['kesepakatan']))
                    ->waitFor('@halaman-penyerahan');
            }

            $this->assertSame($sebelum, (array) $this->penyerahanDb($k['C']['kesepakatan'])[0], 'Data Versi 1 tidak boleh berubah.');
            if (! $ujiSelesai) {
                $this->markTestIncomplete('Riwayat diperiksa setelah persetujuan. Status Selesai memerlukan DUSK_BUKTI_TERMIN.');
            }
        });
    }
}
