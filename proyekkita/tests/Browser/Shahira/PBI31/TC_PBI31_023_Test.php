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
 * TC-PBI31-023 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Database gagal menyimpan setelah berkas tertulis.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-023')]
class TC_PBI31_023_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-023 - Database gagal menyimpan setelah berkas tertulis.
     */
    public function test_TC_PBI31_023_kegagalan_database_membersihkan_berkas(): void
    {
        if (! env('DUSK_GANGGUAN_SIMPAN_TERISOLASI', false)) {
            $this->markTestSkipped('Memerlukan kegagalan penyimpanan terisolasi setelah unggah. Test tidak membuat trigger.');
        }
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC023');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC31-023');
            $id = $k['Utama']['kesepakatan'];
            $tautan = 'https://figma.com/file/abc';

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('katalog.pdf', 'pdf'), $tautan, 'Hasil akhir.');

            $this->kirimPenyerahan($browser)
                ->assertSeeIn('.al.bad', self::MSG_GAGAL_SIMPAN)
                ->assertInputValue('@tautan-hasil', $tautan)
                ->assertInputValue('@deskripsi-hasil', 'Hasil akhir.')
                ->assertVisible('@form-penyerahan');

            $this->assertCount(0, $this->penyerahanDb($id));
            $this->assertSame([], $this->berkasPenyerahanDisk($id), 'Berkas yang sempat ditulis harus dibersihkan.');
        });
    }
}
