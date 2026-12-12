<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-004 (Negatif) - Batas bawah alasan: 9 karakter ditolak, 10 karakter diterima.
 *
 * Precondition : dua kesepakatan Aktif (A dan B) milik UMKM yang sama.
 * Expected     : A ditolak 'Alasan pembatalan minimal 10 karakter.', isian tetap terisi, tidak ada pengajuan A.
 *                B diterima dan tersimpan berstatus pending.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-004')]
class TC_PBI27_004_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_004_alasan_9_ditolak_dan_10_diterima(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser, 2);
            $a = $data['daftar'][0]['kesepakatan'];
            $b = $data['daftar'][1]['kesepakatan'];
            $alasanA = str_repeat('a', 9);
            $alasanB = str_repeat('a', 10);

            $this->masuk($browser, $data['umkm']);

            // Langkah 5-6: kesepakatan A dengan 9 karakter.
            $this->bukaDetailLewatMenu($browser, 'umkm', $a);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, $alasanA);
            $this->kirimPengajuan($browser);
            $browser->assertVisible('@dialog-pembatalan')
                ->assertSeeIn('@galat-alasan-pembatalan', 'Alasan pembatalan minimal 10 karakter.')
                ->assertInputValue('@input-alasan-pembatalan', $alasanA);
            $this->bukti($browser, 'TC_PBI27_004_A');

            // Langkah 7-8: kesepakatan B dengan tepat 10 karakter.
            $this->bukaDetailLewatMenu($browser, 'umkm', $b);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, $alasanB);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim')
                ->assertSeeIn('@status-pengajuan-pembatalan', 'Menunggu Tanggapan');
            $this->bukti($browser, 'TC_PBI27_004_B');

            $this->assertCount(0, $this->pengajuan($a), 'Tidak ada pengajuan untuk kesepakatan A.');
            $pengajuanB = $this->pengajuan($b);
            $this->assertCount(1, $pengajuanB);
            $this->assertSame('pending', $pengajuanB[0]->status->value);
            $this->assertSame($alasanB, $pengajuanB[0]->reason);
        });
    }
}
