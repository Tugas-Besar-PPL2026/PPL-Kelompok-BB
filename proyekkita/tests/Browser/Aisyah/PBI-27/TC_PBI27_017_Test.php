<?php

namespace Tests\Browser\Aisyah\PBI27;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-017 (Negatif) - Kesepakatan berubah tidak Aktif setelah jendela dibuka, lalu pengajuan dikirim.
 *
 * Langkah 7 test case ("penguji lain mengubah status kesepakatan menjadi Selesai di database testing")
 * dijalankan oleh test ini langsung di database dusk, saat dialog UMKM masih terbuka.
 * Expected : Pengiriman ditolak 'Kesepakatan sudah selesai dan tidak dapat dibatalkan.'.
 *            Tidak ada pengajuan maupun notifikasi tersimpan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-017')]
class TC_PBI27_017_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_017_status_dibaca_ulang_saat_menyimpan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1-6: UMKM membuka dialog dan mengisi alasan tanpa mengirim.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);

            // Langkah 7: (penguji lain) ubah status kesepakatan menjadi Selesai.
            $this->ubahStatusLangsung($id, AgreementStatus::Completed);

            // Langkah 8: klik Kirim Pengajuan pada sesi UMKM.
            $this->kirimPengajuan($browser);
            $browser->assertSee('Kesepakatan sudah selesai dan tidak dapat dibatalkan.');
            $this->bukti($browser, 'TC_PBI27_017');

            $this->assertCount(0, $this->pengajuan($id), 'Tidak ada pengajuan tersimpan.');
            $this->assertSame(0, $this->jumlahNotifikasiPengajuan($id), 'Tidak ada notifikasi tersimpan.');
        });
    }
}
