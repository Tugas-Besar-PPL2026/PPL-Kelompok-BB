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
 * TC-PBI32-010 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Versi terakhir sudah Disetujui (A) atau sedang diperbaiki kandidat (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-010')]
class TC_PBI32_010_Test extends DuskTestCase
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
     * TC-PBI32-010 - Versi terakhir sudah Disetujui (A) atau sedang diperbaiki kandidat (B).
     */
    public function test_TC_PBI32_010_versi_sudah_disetujui_atau_sedang_diperbaiki(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC010');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A' => [], 'B' => []], 'TC32-010');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['A'], $k['B']]);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['A'], 'approve', null, 1);
            $this->umkmMemutuskanHasilLewatUi($browser, $k['B'], 'revision', 'Perbaiki warna.', 1);

            $this->masukSebagaiUmkm($browser);
            foreach (['A' => self::MSG_SUDAH_DISETUJUI, 'B' => self::MSG_MENUNGGU_PERBAIKAN] as $label => $template) {
                $pesan = $this->pesan($template, ['v' => 1]);
                $versi = $this->penyerahanDb($k[$label]['kesepakatan'])[0];
                $this->bukaTinjauHasil($browser, $k[$label])
                    ->assertMissing('@form-keputusan')
                    ->assertSeeIn('@info-keputusan', $pesan);
                $this->kirimKeputusanLangsung($browser, $k[$label]['kesepakatan'], [['decision', 'approve'], ['submission_id', (string) $versi->id]])
                    ->waitFor('@halaman-tinjau')
                    ->assertSeeIn('.al.bad', $pesan);
            }

            $this->assertSame('approved', $this->penyerahanDb($k['A']['kesepakatan'])[0]->status);
            $this->assertSame('revision_requested', $this->penyerahanDb($k['B']['kesepakatan'])[0]->status);
        });
    }
}
