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
 * TC-PBI33-003 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Versi 2 hanya tautan (A) atau hanya berkas ZIP (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-003')]
class TC_PBI33_003_Test extends DuskTestCase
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
     * TC-PBI33-003 - Versi 2 hanya tautan (A) atau hanya berkas ZIP (B).
     */
    public function test_TC_PBI33_003_versi_2_hanya_tautan_atau_hanya_zip(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC003');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC33-003');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['A'], $k['B']]);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['A'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['B'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $this->masukSebagaiKandidat($browser, $kandidat);

            $this->kirimVersiPerbaikanLewatUi($browser, $k['A']['judul'], 2, null, 'https://figma.com/file/v2', 'Revisi warna.');
            $this->kirimVersiPerbaikanLewatUi($browser, $k['B']['judul'], 2, $this->berkasUji('label_kemasan_3sku_v2.zip', 'zip'), null, 'Aset label diperbarui.');

            $a = $this->penyerahanDb($k['A']['kesepakatan'])[1];
            $b = $this->penyerahanDb($k['B']['kesepakatan'])[1];
            $this->assertNull($a->file_path);
            $this->assertSame('https://figma.com/file/v2', $a->result_link);
            $this->assertNull($b->result_link);
            $this->assertSame("submissions/{$k['B']['kesepakatan']}/v2/label-kemasan-3sku-v2.zip", $b->file_path);
        });
    }
}
