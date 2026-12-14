<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-012 (Negatif) - Nilai keputusan di luar pilihan dan kolom tambahan diabaikan.
 *
 * Uji HTTP lewat browser: POST memakai cookie sesi login kandidat dan token CSRF halaman yang valid.
 * Input    : decision=cancelled; lalu decision=rejected + catatan valid + requested_by=ID kandidat,
 *            responded_at=2026-01-01, status=approved.
 * Expected : decision=cancelled ditolak 'Pilih keputusan tanggapan.'. Kiriman kedua tersimpan sebagai rejected
 *            dengan responded_at waktu server; requested_by tidak berubah; status approved diabaikan.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-012')]
class TC_PBI28_012_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_012_keputusan_tidak_valid_dan_kolom_tambahan_diabaikan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm');
            $id = $data['kesepakatan'];
            $umkmId = $this->idPengguna($data['umkm']);
            $kandidatId = $this->idPengguna($data['kandidat']);
            $urlTanggapan = $this->urlPermintaan('kandidat', $id, $data['pengajuan']).'/tanggapan';

            // Langkah 1-4: login kandidat, buka halaman Permintaan Pembatalan (sumber sesi dan token CSRF).
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);

            // Langkah 5: POST decision=cancelled.
            $this->kirimPostLewatBrowser($browser, $urlTanggapan, ['decision' => 'cancelled']);
            $browser->waitFor('@galat-keputusan', 10)
                ->assertSeeIn('@galat-keputusan', 'Pilih keputusan tanggapan.');
            $this->bukti($browser, 'TC_PBI28_012_cancelled');
            $this->assertSame('pending', $this->pengajuan($id)->last()->status->value, 'decision=cancelled tidak menyimpan apa pun.');

            // Langkah 6: POST decision=rejected + catatan valid + kolom tambahan.
            $mulai = now()->subMinute();
            $this->kirimPostLewatBrowser($browser, $urlTanggapan, [
                'decision' => 'rejected',
                'catatan' => self::CATATAN_TOLAK_KANDIDAT,
                'requested_by' => (string) $kandidatId,
                'responded_at' => '2026-01-01',
                'status' => 'approved',
            ]);
            $browser->assertSee(self::PESAN_DITOLAK);
            $this->bukti($browser, 'TC_PBI28_012_rejected');

            // Langkah 7: periksa data.
            $pengajuan = $this->pengajuan($id)->last();
            $this->assertSame('rejected', $pengajuan->status->value, 'Tersimpan sebagai rejected; status=approved diabaikan.');
            $this->assertSame($umkmId, (int) $pengajuan->requested_by, 'requested_by tidak berubah (tetap UMKM).');
            $this->assertNotNull($pengajuan->responded_at);
            $this->assertNotSame('2026-01-01', $pengajuan->responded_at->toDateString(), 'responded_at bukan nilai kiriman.');
            $this->assertTrue($pengajuan->responded_at->greaterThanOrEqualTo($mulai), 'responded_at memakai waktu server.');
            $this->assertSame('active', $this->statusKesepakatan($id));
        });
    }
}
