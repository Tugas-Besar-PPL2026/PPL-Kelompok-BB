<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-005 (Negatif) - Batas atas alasan: 1000 karakter diterima, 1001 karakter ditolak.
 *
 * Alasan "ditempel" lewat JavaScript, karena kolom alasan memiliki maxlength 1000 yang memotong ketikan biasa
 * (sesuai catatan test case: "isi nilai lewat script").
 * Expected : A (1001) ditolak 'Alasan pembatalan maksimal 1000 karakter.' dan tidak tersimpan.
 *            B (1000) diterima dan tersimpan utuh 1000 karakter.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-005')]
class TC_PBI27_005_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_005_alasan_1000_diterima_dan_1001_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser, 2);
            $a = $data['daftar'][0]['kesepakatan'];
            $b = $data['daftar'][1]['kesepakatan'];

            $this->masuk($browser, $data['umkm']);

            // Langkah 5-6: kesepakatan A, tempel 1001 karakter.
            $this->bukaDetailLewatMenu($browser, 'umkm', $a);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, str_repeat('a', 1001), lewatScript: true);
            $this->kirimPengajuan($browser);
            $browser->assertVisible('@dialog-pembatalan')
                ->assertSeeIn('@galat-alasan-pembatalan', 'Alasan pembatalan maksimal 1000 karakter.');
            $this->bukti($browser, 'TC_PBI27_005_A');

            // Langkah 7-8: kesepakatan B, tempel tepat 1000 karakter.
            $this->bukaDetailLewatMenu($browser, 'umkm', $b);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, str_repeat('a', 1000), lewatScript: true);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');
            $this->bukti($browser, 'TC_PBI27_005_B');

            $this->assertCount(0, $this->pengajuan($a), 'Alasan 1001 karakter tidak boleh tersimpan.');
            $pengajuanB = $this->pengajuan($b);
            $this->assertCount(1, $pengajuanB);
            $this->assertSame(1000, mb_strlen($pengajuanB[0]->reason), 'Alasan B tersimpan utuh 1000 karakter.');
        });
    }
}
