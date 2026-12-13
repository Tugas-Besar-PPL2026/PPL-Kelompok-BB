<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-003 (Negatif) - Alasan pembatalan dikosongkan atau hanya spasi.
 *
 * Input    : Alasan A kosong, Alasan B 5 spasi.
 * Expected : Kedua kiriman ditolak dengan 'Alasan pembatalan wajib diisi.' di bawah kolom alasan; jendela tetap
 *            terbuka. Tidak ada pengajuan maupun notifikasi tersimpan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-003')]
class TC_PBI27_003_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_003_alasan_kosong_atau_spasi_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);

            // Langkah 7: Alasan A (kosong).
            $this->isiAlasan($browser, '');
            $this->kirimPengajuan($browser);
            $browser->assertVisible('@dialog-pembatalan')
                ->assertSeeIn('@galat-alasan-pembatalan', 'Alasan pembatalan wajib diisi.');
            $this->bukti($browser, 'TC_PBI27_003_kosong');

            // Langkah 8: Alasan B (5 spasi).
            $this->isiAlasan($browser, '     ');
            $this->kirimPengajuan($browser);
            $browser->assertVisible('@dialog-pembatalan')
                ->assertSeeIn('@galat-alasan-pembatalan', 'Alasan pembatalan wajib diisi.');
            $this->bukti($browser, 'TC_PBI27_003_spasi');

            $this->assertCount(0, $this->pengajuan($id), 'Tidak boleh ada pengajuan tersimpan.');
            $this->assertSame(0, $this->jumlahNotifikasiPengajuan($id), 'Tidak boleh ada notifikasi tersimpan.');
        });
    }
}
