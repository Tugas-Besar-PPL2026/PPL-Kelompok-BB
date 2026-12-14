<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-006 (Negatif) - Pengajuan yang sudah ditanggapi tidak dapat ditanggapi lagi.
 *
 * Precondition: pengajuan pembatalan UMKM sudah Ditolak kandidat.
 * Input       : (uji HTTP) POST tanggapan Setujui ke pengajuan yang sama.
 * Expected    : Halaman tampil baca saja berisi keputusan Ditolak, catatan, dan waktu tanggapan.
 *               POST ditolak dengan 'Pengajuan pembatalan ini sudah ditanggapi.'. Kesepakatan tetap Aktif.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-006')]
class TC_PBI28_006_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_006_pengajuan_yang_sudah_ditanggapi_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm');
            $id = $data['kesepakatan'];
            $pengajuanId = $data['pengajuan'];
            $this->tanggapiSebagai($browser, $data['kandidat'], $id, 'tolak', self::CATATAN_TOLAK_KANDIDAT);

            // Langkah 1-5: login kandidat, buka halaman Permintaan Pembatalan pengajuan tersebut (lewat riwayat di detail).
            $this->masuk($browser, $data['kandidat']);
            $this->bukaDetailLewatMenu($browser, 'kandidat', $id)
                ->click("@lihat-pembatalan-{$pengajuanId}")
                ->waitFor('@halaman-pembatalan', 20)
                ->assertPathIs($this->urlPermintaan('kandidat', $id, $pengajuanId))
                ->assertVisible('@tanggapan-baca-saja')
                ->assertMissing('@form-tanggapan-pembatalan')
                ->assertSeeIn('@keputusan-tanggapan', 'Ditolak')
                ->assertSeeIn('@catatan-tanggapan', self::CATATAN_TOLAK_KANDIDAT);
            $waktu = trim($browser->text('@waktu-tanggapan'));
            $this->assertNotSame('-', $waktu, 'Waktu tanggapan ditampilkan.');
            $this->bukti($browser, 'TC_PBI28_006_baca_saja');

            // Langkah 6: (uji HTTP) POST tanggapan Setujui ke pengajuan yang sama.
            $this->kirimPostLewatBrowser($browser, $this->urlPermintaan('kandidat', $id, $pengajuanId).'/tanggapan', ['decision' => 'approved']);
            $browser->assertSee(self::PESAN_SUDAH_DITANGGAPI)
                ->assertSeeIn('@keputusan-tanggapan', 'Ditolak');
            $this->bukti($browser, 'TC_PBI28_006_post');

            $pengajuan = $this->pengajuan($id)->last();
            $this->assertSame('rejected', $pengajuan->status->value, 'Keputusan tetap Ditolak.');
            $this->assertSame('active', $this->statusKesepakatan($id), 'Kesepakatan tetap Aktif.');
        });
    }
}
