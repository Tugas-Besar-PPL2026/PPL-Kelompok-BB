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
 * TC-PBI33-015 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Catatan revisi berisi tag script.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-015')]
class TC_PBI33_015_Test extends DuskTestCase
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
     * TC-PBI33-015 - Catatan revisi berisi tag script.
     */
    public function test_TC_PBI33_015_script_pada_catatan_revisi_tampil_sebagai_teks(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC015');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-015');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', '<script>alert(1)</script>', 1);

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);
            $this->assertTidakAdaDialogAlert($browser);
            $browser->assertSeeIn('@isi-catatan-revisi', '<script>alert(1)</script>')
                ->assertSeeIn('@catatan-versi-1', '<script>alert(1)</script>');
            $html = (string) $browser->script("return document.querySelector('[dusk=\"isi-catatan-revisi\"]').innerHTML;")[0];
            $this->assertStringContainsString('&lt;script&gt;', $html);
        });
    }
}
