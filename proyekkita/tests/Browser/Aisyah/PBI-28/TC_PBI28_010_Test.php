<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-010 (Positif) - Pengaju menerima notifikasi hasil tanggapan.
 *
 * Precondition: kandidat yang sama terikat pada dua kesepakatan Aktif (A dan B); UMKM mengajukan pembatalan pada
 *               keduanya. Bergantung pada halaman Notifikasi (PBI-41).
 * Input       : A Setujui; B Tolak dengan catatan valid.
 * Expected    : UMKM menerima 2 notifikasi: '{nama kandidat} menyetujui pembatalan kesepakatan proyek {judul A}.'
 *               dan '{nama kandidat} menolak pembatalan kesepakatan proyek {judul B}.'.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-010')]
class TC_PBI28_010_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_010_notifikasi_hasil_ke_pengaju(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanDuaPengajuanKandidatSama($browser);
            $nama = $data['kandidat']['nama'];
            $pesanA = "{$nama} menyetujui pembatalan kesepakatan proyek {$data['proyekA']['judul']}.";
            $pesanB = "{$nama} menolak pembatalan kesepakatan proyek {$data['proyekB']['judul']}.";

            // Langkah 1-5: kandidat menyetujui A dan menolak B.
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $data['A']);
            $this->pilihTanggapan($browser, 'setujui');
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DISETUJUI);

            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $data['B']);
            $this->pilihTanggapan($browser, 'tolak');
            $this->isiCatatanTanggapan($browser, self::CATATAN_TOLAK_KANDIDAT);
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DITOLAK);

            // Langkah 6: Keluar, login UMKM, buka menu Notifikasi.
            $this->keluar($browser);
            $this->masuk($browser, $data['umkm']);
            $browser->clickLink('Notifikasi')
                ->waitForLocation('/notifikasi', 20)
                ->waitFor('@daftar-notifikasi', 20)
                ->assertSeeIn('@daftar-notifikasi', $pesanA)
                ->assertSeeIn('@daftar-notifikasi', $pesanB);
            $this->bukti($browser, 'TC_PBI28_010');

            $umkmId = $this->idPengguna($data['umkm']);
            $this->assertSame([$pesanA], $this->pesanNotifikasi($data['A'], $umkmId, 'cancellation_approved'));
            $this->assertSame([$pesanB], $this->pesanNotifikasi($data['B'], $umkmId, 'cancellation_rejected'));
        });
    }
}
