<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-005 (Positif) - Kandidat membuka notifikasi pengajuan pembatalan.
 *
 * Precondition (lewat UI): kesepakatan Aktif, UMKM mengajukan pembatalan (PBI-27), sehingga kandidat memiliki
 *               notifikasi belum dibaca "{UMKM} mengajukan pembatalan kesepakatan proyek {judul}.".
 * Expected    : Diarahkan ke detail kesepakatan terkait. Notifikasi berubah dibaca (is_read = true) dan
 *               jumlah pada badge berkurang 1.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-005')]
class TC_PBI41_005_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_005_buka_notifikasi_kesepakatan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $this->ajukanSebagai($browser, $data['umkm'], $id, self::ALASAN_UMKM);

            $kandidatId = $this->idPengguna($data['kandidat']);
            $pesan = "{$data['umkm']['usaha']} mengajukan pembatalan kesepakatan proyek {$data['proyek']['judul']}.";
            $notifikasiId = $this->idNotifikasi($kandidatId, 'cancellation_requested', $pesan);

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $data['kandidat']);
            $badgeAwal = $this->angkaBadge($browser);
            $this->assertSame($this->jumlahBelumDibaca($kandidatId), $badgeAwal);
            $this->assertGreaterThanOrEqual(1, $badgeAwal);
            $this->bukaLewatLonceng($browser);
            $this->assertSame('belum-dibaca', $this->statusTampil($browser, $notifikasiId));

            // Langkah 6: klik notifikasi pengajuan pembatalan.
            $browser->click("@lihat-aktivitas-{$notifikasiId}")
                ->waitForLocation("/kandidat/kesepakatan/{$id}", 20)
                ->waitFor('@bagian-pembatalan', 20)
                ->assertSee($data['proyek']['judul']);
            $this->bukti($browser, 'TC_PBI41_005_detail');

            // Langkah 7: kembali ke Notifikasi, amati status baca dan badge.
            $this->bukaLewatLonceng($browser);
            $this->assertSame('dibaca', $this->statusTampil($browser, $notifikasiId));
            $this->assertSame($badgeAwal - 1, $this->angkaBadge($browser), 'Badge berkurang 1.');
            $this->assertTrue($this->sudahDibaca($notifikasiId), 'is_read = true.');
            $this->bukti($browser, 'TC_PBI41_005_notifikasi');
        });
    }
}
