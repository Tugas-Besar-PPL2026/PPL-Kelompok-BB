<?php

namespace Tests\Browser\Aisyah\PBI27;

use App\Models\Notification;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-012 (Positif) - Pihak lain menerima notifikasi pengajuan pembatalan.
 *
 * Bergantung pada halaman Notifikasi (PBI-41).
 * Expected : Kandidat menerima 1 notifikasi '{nama UMKM} mengajukan pembatalan kesepakatan proyek {judul proyek}.'.
 *            UMKM pengaju tidak menerima notifikasi untuk pengajuannya sendiri.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-012')]
class TC_PBI27_012_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_012_notifikasi_dikirim_ke_pihak_lain(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $pesan = "{$data['umkm']['usaha']} mengajukan pembatalan kesepakatan proyek {$data['proyek']['judul']}.";

            // Langkah 1-6: UMKM mengajukan pembatalan.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');

            // UMKM pengaju tidak mendapat notifikasi atas pengajuannya sendiri.
            $browser->clickLink('Notifikasi')->waitForLocation('/notifikasi', 20);
            $browser->assertDontSee($pesan);

            // Langkah 7-8: keluar, login kandidat, buka menu Notifikasi.
            $this->keluar($browser);
            $this->masuk($browser, $data['kandidat']);
            $browser->clickLink('Notifikasi')
                ->waitForLocation('/notifikasi', 20)
                ->waitFor('@daftar-notifikasi', 20)
                ->assertSeeIn('@daftar-notifikasi', $pesan);
            $this->bukti($browser, 'TC_PBI27_012');

            // Verifikasi data notifikasi (hanya membaca).
            $kandidatId = $this->idPengguna($data['kandidat']);
            $this->assertSame(1, $this->jumlahNotifikasiPengajuan($id, $kandidatId), 'Kandidat menerima tepat 1 notifikasi.');
            $this->assertSame($pesan, Notification::query()
                ->where('user_id', $kandidatId)->where('type', 'cancellation_requested')->where('related_id', $id)
                ->value('message'));
            $this->assertSame(0, $this->jumlahNotifikasiPengajuan($id, $this->idPengguna($data['umkm'])), 'UMKM pengaju tidak menerima notifikasi.');
        });
    }
}
