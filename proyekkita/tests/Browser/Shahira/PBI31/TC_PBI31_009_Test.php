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
 * TC-PBI31-009 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Format JPG dan PNG diterima.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-009')]
class TC_PBI31_009_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-009 - Format JPG dan PNG diterima.
     */
    public function test_TC_PBI31_009_format_jpg_dan_png_diterima(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC009');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['JPG' => [], 'PNG' => []], 'TC31-009');
            $deskripsi = 'Mockup label final.';

            $this->masukSebagaiKandidat($browser, $kandidat);

            $this->bukaPenyerahanHasil($browser, $k['JPG']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('mockup_label.jpg', 'jpg'), null, $deskripsi);
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1)->assertSeeIn('@berkas-versi-1', 'mockup-label.jpg');

            $this->bukaPenyerahanHasil($browser, $k['PNG']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('mockup_label.png', 'png'), null, $deskripsi);
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1)->assertSeeIn('@berkas-versi-1', 'mockup-label.png');

            $this->assertCount(1, $this->penyerahanDb($k['JPG']['kesepakatan']));
            $this->assertCount(1, $this->penyerahanDb($k['PNG']['kesepakatan']));
        });
    }
}
