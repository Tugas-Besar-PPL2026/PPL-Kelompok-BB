<?php

namespace Tests\Browser\Aisyah\PBI28;

use App\Enums\PaymentStatus;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-001 (Positif) - Kandidat menyetujui pembatalan pada kesepakatan dengan 2 termin.
 *
 * Precondition: kesepakatan Aktif proyek "Desain Menu Musiman Kedai" (2 termin: Rp1.000.000 + Rp1.500.000),
 *               UMKM sudah mengajukan pembatalan (PBI-27). Termin 1 Dikonfirmasi Diterima, termin 2 Belum Dibayar
 *               (status pembayaran disiapkan langsung di database testing, lihat TanggapanPembatalanDuskTestCase).
 * Input       : Setujui, catatan "Saya setuju, terima kasih atas kerja samanya."
 * Expected    : 'Pembatalan disetujui. Kesepakatan sekarang berstatus Dibatalkan.'; halaman baca saja;
 *               pengajuan approved + responded_at; kesepakatan Dibatalkan; termin 1 tetap Dikonfirmasi Diterima,
 *               termin 2 menjadi Dibatalkan.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-001')]
class TC_PBI28_001_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_001_kandidat_menyetujui_pembatalan_dua_termin(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm', [1000000, 1500000]);
            $id = $data['kesepakatan'];
            $this->aturPembayaranLangsung($id, [1 => PaymentStatus::Confirmed, 2 => PaymentStatus::Pending]);

            // Langkah 1-5: login kandidat, buka notifikasi pengajuan pembatalan lalu "Tanggapi".
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatNotifikasi($browser, $id, $this->idPengguna($data['kandidat']));

            // Langkah 6: baca alasan dan rincian dampak pada panel kiri.
            $browser->assertSeeIn('@alasan-pembatalan', self::ALASAN_UMKM)
                ->assertSeeIn('@status-pembatalan', 'Menunggu Tanggapan')
                ->assertSeeIn('@dampak-pembatalan', 'berubah menjadi Dibatalkan')
                ->assertSeeIn('@dampak-pembatalan', '(dikonfirmasi diterima) tetap tersimpan')
                ->assertSeeIn('@dampak-pembatalan', 'yang belum dibayar ditandai Dibatalkan');

            // Langkah 7-8: pilih Setujui Pembatalan, isi catatan, Kirim Tanggapan.
            $this->pilihTanggapan($browser, 'setujui');
            $this->isiCatatanTanggapan($browser, self::CATATAN_SETUJU);
            $this->kirimTanggapan($browser);

            // Langkah 9: pesan, halaman baca saja, data kesepakatan dan pembayaran.
            $browser->assertSee(self::PESAN_DISETUJUI)
                ->assertVisible('@tanggapan-baca-saja')
                ->assertMissing('@form-tanggapan-pembatalan')
                ->assertSeeIn('@keputusan-tanggapan', 'Disetujui')
                ->assertSeeIn('@status-kesepakatan', 'Dibatalkan');
            $this->bukti($browser, 'TC_PBI28_001');

            $pengajuan = $this->pengajuan($id)->last();
            $this->assertSame('approved', $pengajuan->status->value);
            $this->assertNotNull($pengajuan->responded_at, 'responded_at terisi.');
            $this->assertSame(self::CATATAN_SETUJU, $pengajuan->response_note);
            $this->assertSame('cancelled', $this->statusKesepakatan($id));
            $this->assertSame([1 => 'confirmed', 2 => 'cancelled'], $this->statusPembayaran($id));
        });
    }
}
