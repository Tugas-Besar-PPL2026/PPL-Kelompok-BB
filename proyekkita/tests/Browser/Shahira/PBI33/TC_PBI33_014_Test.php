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
 * TC-PBI33-014 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Database gagal saat menyimpan Versi 2.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-014')]
class TC_PBI33_014_Test extends DuskTestCase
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
     * TC-PBI33-014 - Database gagal saat menyimpan Versi 2.
     */
    public function test_TC_PBI33_014_kegagalan_simpan_versi_2_membersihkan_berkas(): void
    {
        if (! env('DUSK_GANGGUAN_SIMPAN_TERISOLASI', false)) {
            $this->markTestSkipped('Memerlukan kegagalan penyimpanan terisolasi setelah unggah. Test tidak membuat trigger.');
        }
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC014');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-014');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);

            $tautan = 'https://figma.com/file/v2';
            $this->isiFormPenyerahan($browser, $this->berkasUji('katalog_v2.pdf', 'pdf'), $tautan, 'Revisi.');

            $this->kirimPenyerahan($browser)
                ->assertSeeIn('.al.bad', self::MSG_GAGAL_SIMPAN)
                ->assertInputValue('@tautan-hasil', $tautan)
                ->assertInputValue('@deskripsi-hasil', 'Revisi.')
                ->assertPresent('@catatan-revisi');

            $rows = $this->penyerahanDb($id);
            $this->assertCount(1, $rows);
            $this->assertSame('revision_requested', $rows[0]->status);
            $this->assertSame([], array_values(array_filter($this->berkasPenyerahanDisk($id), fn ($p) => str_contains($p, '/v2/'))));
        });
    }
}
