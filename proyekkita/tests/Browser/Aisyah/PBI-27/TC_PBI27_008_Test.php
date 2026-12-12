<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-008 (Negatif) - Masih ada pengajuan pending dari pihak lain.
 *
 * Precondition : kandidat sudah mengajukan pembatalan (lewat UI) yang masih Menunggu Tanggapan.
 * Expected     : Detail menampilkan info '{nama kandidat} mengajukan pembatalan' dan tombol Tanggapi; tombol
 *                'Ajukan Pembatalan' tidak tampil. POST ditolak 'Masih ada pengajuan pembatalan yang menunggu
 *                tanggapan.'. Tetap hanya 1 pengajuan pending.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-008')]
class TC_PBI27_008_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_008_pengajuan_pending_kedua_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $this->ajukanSebagai($browser, $data['kandidat'], $id, self::ALASAN_KANDIDAT);

            // Langkah 1-5: login UMKM, buka detail lewat menu.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);

            // Langkah 6: amati bagian pembatalan.
            $browser->assertSeeIn('@info-pembatalan-perlu-tanggapan', "{$data['kandidat']['nama']} mengajukan pembatalan")
                ->assertVisible('@tanggapi-pembatalan')
                ->assertMissing('@ajukan-pembatalan');
            $this->bukti($browser, 'TC_PBI27_008_detail');

            // Langkah 7: (uji HTTP) POST pengajuan dengan alasan valid.
            $this->kirimPostLewatBrowser($browser, "/umkm/kesepakatan/{$id}/pembatalan", ['alasan_pembatalan' => self::ALASAN_UMKM]);
            $browser->assertSee('Masih ada pengajuan pembatalan yang menunggu tanggapan.');
            $this->bukti($browser, 'TC_PBI27_008_post');

            // Langkah 8: periksa jumlah pengajuan.
            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan, 'Tetap hanya 1 pengajuan.');
            $this->assertSame('pending', $pengajuan[0]->status->value);
            $this->assertSame($this->idPengguna($data['kandidat']), (int) $pengajuan[0]->requested_by);
        });
    }
}
