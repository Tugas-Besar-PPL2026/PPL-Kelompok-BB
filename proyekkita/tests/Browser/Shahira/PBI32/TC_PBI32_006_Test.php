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
 * TC-PBI32-006 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Catatan revisi 2001 karakter ditolak (A) dan 2000 karakter diterima (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-006')]
class TC_PBI32_006_Test extends DuskTestCase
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
     * TC-PBI32-006 - Catatan revisi 2001 karakter ditolak (A) dan 2000 karakter diterima (B).
     */
    public function test_TC_PBI32_006_batas_catatan_2001_ditolak_2000_diterima(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC006');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC32-006');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);

            $this->simpanKeputusanTinjau($browser, 'revision', str_repeat('a', 2001))
                ->assertSeeIn('@error-catatan', self::MSG_CATATAN_MAKS)
                ->assertSeeIn('@hitung-catatan', '2001/2000');
            $this->assertCount(0, $this->revisiDb((int) $v1->id));

            $this->simpanKeputusanTinjau($browser, 'revision', str_repeat('a', 2000))
                ->assertSee($this->pesan(self::MSG_REVISI_TERKIRIM, ['v' => 1]));
            $browser->click('[dusk="catatan-baris-1"] summary')
                ->assertSeeIn('@catatan-baris-1', str_repeat('a', 2000));
            $this->assertSame(2000, mb_strlen($this->revisiDb((int) $v1->id)[0]->note));
        });
    }
}
