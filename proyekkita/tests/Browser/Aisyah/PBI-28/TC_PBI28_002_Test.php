<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-002 (Positif) - UMKM menyetujui pembatalan yang diajukan kandidat.
 *
 * Input    : Setujui; catatan kosong.
 * Expected : Pembatalan disetujui; kesepakatan Dibatalkan. Kandidat menerima notifikasi
 *            '{nama UMKM} menyetujui pembatalan kesepakatan proyek Desain Menu Musiman Kedai.'.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-002')]
class TC_PBI28_002_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_002_umkm_menyetujui_pembatalan_dari_kandidat(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'kandidat');
            $id = $data['kesepakatan'];
            $pesan = "{$data['umkm']['usaha']} menyetujui pembatalan kesepakatan proyek {$data['proyek']['judul']}.";

            // Langkah 1-5: login UMKM, buka detail kesepakatan lalu "Tanggapi".
            $this->masuk($browser, $data['umkm']);
            $this->bukaPermintaanLewatDetail($browser, 'umkm', $id);
            $browser->assertSeeIn('@alasan-pembatalan', self::ALASAN_KANDIDAT);

            // Langkah 6: Setujui Pembatalan tanpa catatan, Kirim Tanggapan.
            $this->pilihTanggapan($browser, 'setujui');
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DISETUJUI)
                ->assertSeeIn('@status-kesepakatan', 'Dibatalkan');
            $this->bukti($browser, 'TC_PBI28_002_umkm');

            // Langkah 7: status kesepakatan dan notifikasi kandidat.
            $this->assertSame('cancelled', $this->statusKesepakatan($id));
            $this->assertSame('approved', $this->pengajuan($id)->last()->status->value);
            $this->assertNull($this->pengajuan($id)->last()->response_note, 'Catatan kosong disimpan sebagai null.');

            $this->keluar($browser);
            $this->masuk($browser, $data['kandidat']);
            $browser->clickLink('Notifikasi')
                ->waitForLocation('/notifikasi', 20)
                ->waitFor('@daftar-notifikasi', 20)
                ->assertSeeIn('@daftar-notifikasi', $pesan);
            $this->bukti($browser, 'TC_PBI28_002_notifikasi');

            $this->assertSame([$pesan], $this->pesanNotifikasi($id, $this->idPengguna($data['kandidat']), 'cancellation_approved'));
        });
    }
}
