<?php

namespace Tests\Browser\Shahira\PBI32;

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
 * TC-PBI32-018 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Kesepakatan dengan batas revisi 0 kali.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-018')]
class TC_PBI32_018_Test extends DuskTestCase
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
     * TC-PBI32-018 - Kesepakatan dengan batas revisi 0 kali.
     */
    public function test_TC_PBI32_018_batas_revisi_nol_opsi_revisi_nonaktif(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC018');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => ['revision_limit' => 0]], 'TC32-018');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);

            $browser->assertSeeIn('@kuota-revisi-umkm', '0 dari 0')
                ->assertSeeIn('@keterangan-revisi', 'Batas revisi sudah habis. Hasil pekerjaan hanya dapat disetujui.');
            $this->assertTrue((bool) $browser->script("return document.querySelector('[dusk=\"keputusan-revisi\"]').disabled;")[0]);
            $this->assertFalse((bool) $browser->script("return document.querySelector('[dusk=\"keputusan-setujui\"]').disabled;")[0]);
            
            // Verifikasi database read-only: kuota nol dan V1 tetap menunggu tinjauan.
            $limit = \Illuminate\Support\Facades\DB::table('agreements')->where('id', $id)->value('revision_limit');
            $this->assertNotNull($limit);
            $this->assertSame(0, (int) $limit);
            $rows = $this->penyerahanDb($id);
            $this->assertCount(1, $rows);
            $this->assertSame(1, (int) $rows[0]->version_number);
            $this->assertSame('submitted', $rows[0]->status);
            $this->assertEquals($v1, $rows[0]);
            $this->assertCount(0, $this->revisiDb((int) $v1->id));
        });
    }
}
