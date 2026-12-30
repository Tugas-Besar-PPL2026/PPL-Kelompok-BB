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
 * TC-PBI32-008 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Kesepakatan Dibatalkan (A) dan berubah tidak Aktif setelah halaman dibuka (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-008')]
class TC_PBI32_008_Test extends DuskTestCase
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
     * TC-PBI32-008 - Kesepakatan Dibatalkan (A) dan berubah tidak Aktif setelah halaman dibuka (B).
     */
    public function test_TC_PBI32_008_kesepakatan_tidak_aktif_menolak_keputusan(): void
    {
        $this->browse(function (Browser $browser, Browser $lain) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC008');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC32-008');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['A'], $k['B']]);
            $pesan = 'Kesepakatan berstatus Dibatalkan. Hasil pekerjaan hanya dapat ditinjau pada kesepakatan Aktif.';
            $vA = $this->penyerahanDb($k['A']['kesepakatan'])[0];
            $this->batalkanLewatUi($lain, $kandidat, $k['A']['kesepakatan']);

            $this->masukSebagaiUmkm($browser);
            // Akses URL pemilik langsung: tombol navigasi disembunyikan ketika status tidak aktif.
            $browser->visit($this->urlTinjau($k['A']['kesepakatan']))
                ->waitFor('@halaman-tinjau')
                ->assertSee('Tinjau Hasil Pekerjaan')
                ->assertSeeIn('@judul-proyek', $k['A']['judul'])
                ->assertMissing('@form-keputusan')
                ->assertSeeIn('@info-keputusan', $pesan);
            $this->kirimKeputusanLangsung($browser, $k['A']['kesepakatan'], [['decision', 'approve'], ['submission_id', (string) $vA->id]])
                ->waitFor('@halaman-tinjau')
                ->assertSeeIn('.al.bad', $pesan);

            $this->bukaTinjauHasil($browser, $k['B']);
            $browser->radio('decision', 'approve');
            $this->batalkanLewatUi($lain, $kandidat, $k['B']['kesepakatan']);
            $this->simpanKeputusanTinjau($browser, null, null)->assertSeeIn('.al.bad', $pesan);

            $this->assertSame('submitted', $this->penyerahanDb($k['A']['kesepakatan'])[0]->status);
            $this->assertSame('submitted', $this->penyerahanDb($k['B']['kesepakatan'])[0]->status);
        });
    }
}
