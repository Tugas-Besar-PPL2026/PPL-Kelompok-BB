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
 * TC-PBI32-015 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - UMKM lain, ID versi kesepakatan lain, dan berkas hilang.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-015')]
class TC_PBI32_015_Test extends DuskTestCase
{
    use AlurE2EProyekKita;
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PeninjauanHasilE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI32-015 - UMKM lain, ID versi kesepakatan lain, dan berkas hilang.
     */
    public function test_TC_PBI32_015_akses_berkas_umkm_tidak_berhak(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC015');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC32-015');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['A'], $k['B']]);
            $subA = $this->penyerahanDb($k['A']['kesepakatan'])[0];
            $subB = $this->penyerahanDb($k['B']['kesepakatan'])[0];
            $urlA = $this->urlBerkasUmkm($k['A']['kesepakatan'], (int) $subA->id);

            $kode = $this->kodeUnik();
            $this->daftar($browser, 'umkm', "UMKM Lain Dusk {$kode}", "dusk.umkm.lain.{$kode}@proyekkita.test", self::SANDI_E2E);
            $browser->visit($urlA);
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit('/umkm/profil');
            $this->keluar($browser);

            $this->masukSebagaiUmkm($browser);
            $browser->visit($this->urlBerkasUmkm($k['A']['kesepakatan'], (int) $subB->id));
            $this->assertHalamanGalat($browser, 404, 'Not Found');

            $hilang = $this->penyerahanTanpaBerkasFisik();
            $browser->visit($this->urlBerkasUmkm((int) $hilang->agreement_id, (int) $hilang->id));
            $this->assertHalamanGalat($browser, 404, self::MSG_BERKAS_TIDAK_ADA);
        });
    }
}
