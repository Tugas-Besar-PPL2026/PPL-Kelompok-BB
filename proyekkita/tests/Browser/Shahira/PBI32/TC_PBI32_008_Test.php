<?php

namespace Tests\Browser\Shahira\PBI32;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\AlurE2EProyekKita;
use Tests\Browser\Concerns\BerkasUjiPenyerahanE2E;
use Tests\Browser\Concerns\DataDefaultPbi16E2E;
use Tests\Browser\Concerns\MenjagaDatabaseE2E;
use Tests\Browser\Concerns\PeninjauanHasilE2E;
use Tests\Browser\Concerns\PersiapanLamaranE2E;
use Tests\Browser\Concerns\PersiapanPenyerahanE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI32-008 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Kesepakatan dengan batas revisi 0 kali.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-008')]
class TC_PBI32_008_Test extends DuskTestCase
{
    use AlurE2EProyekKita;
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PeninjauanHasilE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI32-008 - Kesepakatan dengan batas revisi 0 kali.
     */
    public function test_TC_PBI32_008_batas_revisi_nol_opsi_revisi_nonaktif(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC008');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => ['revision_limit' => 0]], 'TC32-008');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);

            $browser->assertSeeIn('@kuota-revisi-umkm', '0 dari 0')
                ->assertSeeIn('@keterangan-revisi', 'Batas revisi sudah habis. Hasil pekerjaan hanya dapat disetujui.');
            $this->assertTrue((bool) $browser->script("return document.querySelector('[dusk=\"keputusan-revisi\"]').disabled;")[0]);
            $this->assertFalse((bool) $browser->script("return document.querySelector('[dusk=\"keputusan-setujui\"]').disabled;")[0]);
        });
    }
}
