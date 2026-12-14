<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-011 (Negatif) - Bukan pihak kesepakatan, atau ID pengajuan tidak cocok dengan kesepakatan.
 *
 * Precondition: kesepakatan K1 (kandidat K1) dan K2 (kandidat K2) pada proyek yang sama, masing-masing punya
 *               pengajuan pembatalan pending dari UMKM. Kandidat K2 adalah "kandidat lain" yang tidak terkait K1.
 * Expected    : Respons 404 untuk kedua kondisi. Tidak ada pengajuan yang berubah.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-011')]
class TC_PBI28_011_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_011_bukan_pihak_atau_pengajuan_tidak_cocok_404(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser, 2);
            [$k1, $k2] = $data['daftar'];
            $this->ajukanSebagai($browser, $data['umkm'], $k1['kesepakatan'], self::ALASAN_UMKM);
            $this->ajukanSebagai($browser, $data['umkm'], $k2['kesepakatan'], self::ALASAN_UMKM);
            $pengajuanK1 = $this->idPengajuanMenunggu($k1['kesepakatan']);
            $pengajuanK2 = $this->idPengajuanMenunggu($k2['kesepakatan']);
            $urlK1 = $this->urlPermintaan('kandidat', $k1['kesepakatan'], $pengajuanK1);

            // Langkah 1: kandidat lain (K2) membuka halaman Permintaan Pembatalan K1 lalu mengirim POST tanggapan.
            $this->masuk($browser, $k2['kandidat']);
            $browser->visit($urlK1)
                ->assertSee('404')
                ->assertMissing('@halaman-pembatalan')
                ->assertDontSee(self::ALASAN_UMKM);
            $this->bukti($browser, 'TC_PBI28_011_lihat');

            $browser->visit('/kandidat/profil');
            $this->kirimPostLewatBrowser($browser, "{$urlK1}/tanggapan", ['decision' => 'approved']);
            $browser->assertSee('404');
            $this->bukti($browser, 'TC_PBI28_011_post_bukan_pihak');

            // Langkah 2: kandidat pihak K1 mengirim POST dengan ID pengajuan milik K2.
            $this->keluar($browser);
            $this->masuk($browser, $k1['kandidat']);
            $this->kirimPostLewatBrowser(
                $browser,
                $this->urlPermintaan('kandidat', $k1['kesepakatan'], $pengajuanK2).'/tanggapan',
                ['decision' => 'approved']
            );
            $browser->assertSee('404');
            $this->bukti($browser, 'TC_PBI28_011_post_tidak_cocok');

            foreach ([$k1['kesepakatan'], $k2['kesepakatan']] as $id) {
                $this->assertSame('pending', $this->pengajuan($id)->last()->status->value, "Pengajuan kesepakatan {$id} tidak berubah.");
                $this->assertSame('active', $this->statusKesepakatan($id));
            }
        });
    }
}
