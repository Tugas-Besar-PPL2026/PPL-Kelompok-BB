<?php

namespace Tests\Browser\Aisyah\PBI28;

use App\Enums\ApplicationStatus;
use App\Models\Agreement;
use App\Models\Application;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-004 (Positif) - Kandidat menolak pembatalan dengan catatan.
 *
 * Input    : Tolak, catatan "Desain sudah 70% selesai, saya ingin menyelesaikan proyek sesuai kesepakatan."
 * Expected : 'Pembatalan ditolak. Kesepakatan tetap Aktif.'. Pengajuan rejected + responded_at; kesepakatan tetap
 *            Aktif; pembayaran dan kuota tidak berubah. Tombol 'Ajukan Pembatalan' tampil lagi di detail kesepakatan.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-004')]
class TC_PBI28_004_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_004_kandidat_menolak_pembatalan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm');
            $id = $data['kesepakatan'];
            $pembayaranAwal = $this->statusPembayaran($id);
            $lamaranId = (int) Agreement::query()->whereKey($id)->value('application_id');

            // Langkah 1-5: login kandidat, buka permintaan pembatalan.
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);

            // Langkah 6-7: Tolak Pembatalan dengan catatan, Kirim Tanggapan.
            $this->pilihTanggapan($browser, 'tolak');
            $this->isiCatatanTanggapan($browser, self::CATATAN_TOLAK_KANDIDAT);
            $this->kirimTanggapan($browser);

            // Langkah 8: pesan dan data kesepakatan.
            $browser->assertSee(self::PESAN_DITOLAK)
                ->assertSeeIn('@keputusan-tanggapan', 'Ditolak')
                ->assertSeeIn('@status-kesepakatan', 'Aktif');
            $this->bukti($browser, 'TC_PBI28_004_tanggapan');

            // Tombol 'Ajukan Pembatalan' tampil lagi pada detail kesepakatan.
            $this->bukaDetailLewatUrl($browser, 'kandidat', $id)
                ->assertVisible('@ajukan-pembatalan')
                ->assertSeeIn('@riwayat-pembatalan', self::CATATAN_TOLAK_KANDIDAT);
            $this->bukti($browser, 'TC_PBI28_004_detail');

            $pengajuan = $this->pengajuan($id)->last();
            $this->assertSame('rejected', $pengajuan->status->value);
            $this->assertNotNull($pengajuan->responded_at, 'responded_at terisi.');
            $this->assertSame(self::CATATAN_TOLAK_KANDIDAT, $pengajuan->response_note);
            $this->assertSame('active', $this->statusKesepakatan($id));
            $this->assertSame($pembayaranAwal, $this->statusPembayaran($id), 'Pembayaran tidak berubah.');
            $this->assertSame(ApplicationStatus::Accepted, Application::query()->findOrFail($lamaranId)->status, 'Kuota tidak berubah: lamaran tetap Diterima.');
        });
    }
}
