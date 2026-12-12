<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-006 (Negatif) - Spasi di awal/akhir alasan dibuang sebelum validasi dan penyimpanan.
 *
 * Input    : A = 3 spasi + 9 'a' + 3 spasi, B = 3 spasi + 10 'a' + 3 spasi.
 * Expected : A ditolak 'Alasan pembatalan minimal 10 karakter.'. B diterima dan tersimpan tepat 10 'a'.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-006')]
class TC_PBI27_006_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_006_spasi_tepi_dibuang(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser, 2);
            $a = $data['daftar'][0]['kesepakatan'];
            $b = $data['daftar'][1]['kesepakatan'];

            $this->masuk($browser, $data['umkm']);

            // Langkah 5-6: kesepakatan A.
            $this->bukaDetailLewatMenu($browser, 'umkm', $a);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, '   '.str_repeat('a', 9).'   ');
            $this->kirimPengajuan($browser);
            $browser->assertSeeIn('@galat-alasan-pembatalan', 'Alasan pembatalan minimal 10 karakter.');
            $this->bukti($browser, 'TC_PBI27_006_A');

            // Langkah 7-8: kesepakatan B.
            $this->bukaDetailLewatMenu($browser, 'umkm', $b);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, '   '.str_repeat('a', 10).'   ');
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');
            $this->bukti($browser, 'TC_PBI27_006_B');

            // Langkah 9: periksa alasan yang tersimpan.
            $this->assertCount(0, $this->pengajuan($a));
            $pengajuanB = $this->pengajuan($b);
            $this->assertCount(1, $pengajuanB);
            $this->assertSame(str_repeat('a', 10), $pengajuanB[0]->reason, 'Tersimpan tepat 10 karakter tanpa spasi tepi.');
        });
    }
}
