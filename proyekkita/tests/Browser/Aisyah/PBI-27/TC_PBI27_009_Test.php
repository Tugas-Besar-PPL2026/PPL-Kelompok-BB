<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-009 (Positif) - Pengajuan baru boleh dibuat setelah pengajuan sebelumnya ditolak.
 *
 * Precondition : pengajuan UMKM sebelumnya sudah Ditolak kandidat (lewat UI PBI-28).
 * Expected     : Riwayat menampilkan pengajuan lama berstatus Ditolak; tombol 'Ajukan Pembatalan' tampil.
 *                Pengajuan baru diterima. Tersimpan 2 baris: 1 rejected dan 1 pending.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-009')]
class TC_PBI27_009_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_009_boleh_mengajukan_ulang_setelah_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $this->ajukanSebagai($browser, $data['umkm'], $id, self::ALASAN_UMKM);
            $this->tanggapiSebagai($browser, $data['kandidat'], $id, 'tolak', self::CATATAN_TOLAK);

            // Langkah 1-5: login UMKM, buka detail lewat menu.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);

            // Langkah 6: amati riwayat dan tombol.
            $browser->assertSeeIn('@riwayat-pembatalan', 'Ditolak')
                ->assertSeeIn('@riwayat-pembatalan', self::CATATAN_TOLAK)
                ->assertVisible('@ajukan-pembatalan');
            $this->bukti($browser, 'TC_PBI27_009_riwayat');

            // Langkah 7: ajukan ulang.
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim')
                ->assertSeeIn('@status-pengajuan-pembatalan', 'Menunggu Tanggapan');
            $this->bukti($browser, 'TC_PBI27_009_baru');

            // Langkah 8: periksa data pengajuan.
            $status = $this->pengajuan($id)->map(fn ($c) => $c->status->value)->all();
            $this->assertSame(['rejected', 'pending'], $status, 'Tersimpan 2 baris: 1 rejected lalu 1 pending.');
        });
    }
}
