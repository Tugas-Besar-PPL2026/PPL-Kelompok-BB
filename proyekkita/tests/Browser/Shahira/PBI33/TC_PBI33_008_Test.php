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
 * TC-PBI33-008 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Versi 2 sudah dikirim dan sedang ditinjau.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-008')]
class TC_PBI33_008_Test extends DuskTestCase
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
     * TC-PBI33-008 - Versi 2 sudah dikirim dan sedang ditinjau.
     */
    public function test_TC_PBI33_008_versi_2_sedang_ditinjau_menolak_versi_baru(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC008');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-008');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiKandidat($browser, $kandidat);

            $this->kirimVersiPerbaikanLewatUi($browser, $k['Utama']['judul'], 2, null, 'https://figma.com/file/v2', 'Revisi warna.');
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul'])
                ->assertMissing('@catatan-revisi')
                ->assertMissing('@form-penyerahan')
                ->assertSeeIn('@info-penyerahan', 'Versi 2 sedang ditinjau UMKM.');
            $this->kirimPenyerahanLangsung($browser, $id, [['result_link', 'https://figma.com/file/v3'], ['description', 'Versi lain.']])
                ->waitFor('@halaman-penyerahan')
                ->assertSeeIn('.al.bad', 'Hasil pekerjaan Versi 2 sedang ditinjau UMKM. Versi baru belum dapat dikirim.');
            $this->assertCount(2, $this->penyerahanDb($id));
        });
    }
}
