<?php

namespace Tests\Browser\Shahira\PBI32;

use Carbon\Carbon;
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
 * TC-PBI32-015 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Riwayat dua versi dengan catatan revisi dan versi terbaru.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-015')]
class TC_PBI32_015_Test extends DuskTestCase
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
     * TC-PBI32-015 - Riwayat dua versi dengan catatan revisi dan versi terbaru.
     */
    public function test_TC_PBI32_015_riwayat_versi_tabel_dan_versi_terbaru(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC015');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC32-015');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];

            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap', 1);
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->kirimVersiPerbaikanLewatUi($browser, $k['Utama']['judul'], 2, null, 'https://figma.com/file/v2', 'Warna label diperbaiki.');
            $this->keluar($browser);
            $rows = $this->penyerahanDb($id);

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama'])
                ->assertSeeIn('@versi-terbaru', 'Penyerahan Versi 2')
                ->assertSeeIn('@versi-terbaru', 'Deskripsi perubahan dari kandidat')
                ->assertSeeIn('@deskripsi-terbaru', 'Warna label diperbaiki.')
                ->assertSeeIn('@status-baris-2', 'Menunggu Tinjauan')
                ->assertSeeIn('@catatan-baris-2', '–')
                ->assertSeeIn('@status-baris-1', 'Perlu Revisi')
                ->assertSeeIn('@catatan-baris-1', 'Warna label terlalu gelap')
                ->assertSeeIn('@baris-versi-1', Carbon::parse($rows[0]->submitted_at, 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y'))
                ->assertSeeIn('@kuota-revisi-umkm', '1 dari 2');
            $browser->click('[dusk="arsip-1"] summary')->waitFor('[dusk="arsip-1"] a')
                ->assertSeeIn('@arsip-1', 'Katalog dan label versi pertama.')
                ->assertAttribute('[dusk="arsip-1"] a', 'href', url($this->urlBerkasUmkm($id, (int) $rows[0]->id)));
            $urutan = $browser->script(
                "return [...document.querySelectorAll('[dusk^=\"baris-versi-\"]')].map(e => e.getAttribute('dusk'));"
            )[0];
            $this->assertSame(['baris-versi-2', 'baris-versi-1'], $urutan);
        });
    }
}
