<?php

namespace Tests\Browser\Aisyah\PBI28;

use App\Enums\PaymentStatus;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-009 (Positif) - Pembayaran Menunggu Konfirmasi dan Dilaporkan Belum Diterima tidak diubah.
 *
 * Precondition: skema 3 termin (proyek dibuat lewat UI); termin 1 Menunggu Konfirmasi (paid), termin 2 Dilaporkan
 *               Belum Diterima (reported), termin 3 Belum Dibayar (pending), disiapkan langsung di database
 *               testing. UMKM sudah mengajukan pembatalan.
 * Expected    : Termin 1 tetap Menunggu Konfirmasi, termin 2 tetap Dilaporkan Belum Diterima, termin 3 Dibatalkan.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-009')]
class TC_PBI28_009_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_009_hanya_pembayaran_pending_yang_dibatalkan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm', [1000000, 750000, 750000]);
            $id = $data['kesepakatan'];
            $this->aturPembayaranLangsung($id, [
                1 => PaymentStatus::Paid,
                2 => PaymentStatus::Reported,
                3 => PaymentStatus::Pending,
            ]);

            // Langkah 1-5: login kandidat, buka permintaan pembatalan; dampak per termin terlihat.
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);
            $browser->assertSeeIn('@dampak-pembatalan', '(menunggu konfirmasi) tetap tersimpan')
                ->assertSeeIn('@dampak-pembatalan', '(dilaporkan belum diterima) tetap tersimpan')
                ->assertSeeIn('@dampak-pembatalan', 'Termin 3');
            $this->bukti($browser, 'TC_PBI28_009_dampak');

            // Langkah 6: Setujui pembatalan.
            $this->pilihTanggapan($browser, 'setujui');
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DISETUJUI);
            $this->bukti($browser, 'TC_PBI28_009');

            // Langkah 7: status ketiga termin.
            $this->assertSame([1 => 'paid', 2 => 'reported', 3 => 'cancelled'], $this->statusPembayaran($id));
            $this->assertSame('cancelled', $this->statusKesepakatan($id));
        });
    }
}
