<?php

namespace Tests\Browser\Aisyah\PBI27;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-007 (Negatif) - Kesepakatan yang tidak Aktif tidak dapat diajukan pembatalan.
 *
 * Precondition : UMKM dengan lima kesepakatan berstatus Draf, Menunggu Persetujuan, Ditolak, Selesai, Dibatalkan.
 *                Draf / Menunggu Persetujuan / Ditolak dibuat lewat UI (PBI-24/25). Dibatalkan lewat UI
 *                (pengajuan PBI-27 lalu disetujui kandidat lewat PBI-28). Selesai diatur langsung di database
 *                testing karena aplikasi belum punya alur UI yang menghasilkan status Selesai.
 * Expected     : Tombol 'Ajukan Pembatalan' tidak tampil pada kelima kesepakatan. POST ditolak dengan pesan
 *                sesuai status. Tidak ada pengajuan baru tersimpan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-007')]
class TC_PBI27_007_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_007_kesepakatan_tidak_aktif_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
            $proyek = $this->siapkanProyekTerbit($browser, $umkm, self::LABEL_PROYEK, 5, true);

            $draf = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K1', 'draf');
            $dikirim = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K2', 'dikirim');
            $ditolak = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K3', 'ditolak');
            $selesai = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K4', 'aktif');
            $dibatalkan = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K5', 'aktif');

            $this->ajukanSebagai($browser, $umkm, $dibatalkan['kesepakatan'], self::ALASAN_UMKM);
            $this->tanggapiSebagai($browser, $dibatalkan['kandidat'], $dibatalkan['kesepakatan'], 'setujui');
            $this->persiapan('status Selesai (langsung di database testing)', fn () => $this->ubahStatusLangsung($selesai['kesepakatan'], AgreementStatus::Completed));

            $kasus = [
                'Draf' => [$draf['kesepakatan'], 'Kesepakatan belum aktif sehingga belum dapat dibatalkan.'],
                'Menunggu Persetujuan' => [$dikirim['kesepakatan'], 'Kesepakatan belum aktif sehingga belum dapat dibatalkan.'],
                'Ditolak' => [$ditolak['kesepakatan'], 'Kesepakatan ditolak sehingga tidak perlu dibatalkan.'],
                'Selesai' => [$selesai['kesepakatan'], 'Kesepakatan sudah selesai dan tidak dapat dibatalkan.'],
                'Dibatalkan' => [$dibatalkan['kesepakatan'], 'Kesepakatan sudah dibatalkan.'],
            ];
            $sebelum = array_map(fn ($k) => $this->pengajuan($k[0])->count(), $kasus);

            // Langkah 1-4: login UMKM.
            $this->masuk($browser, $umkm);

            foreach ($kasus as $status => [$id, $pesan]) {
                // Langkah 5: buka detail; Draf diarahkan ke halaman Susun Kesepakatan.
                $browser->visit("/umkm/kesepakatan/{$id}")
                    ->waitFor($status === 'Draf' ? '@form-kesepakatan' : '@detail-kesepakatan', 20)
                    ->assertMissing('@ajukan-pembatalan');

                // Langkah 6: (uji HTTP) POST pengajuan dengan alasan valid.
                $this->kirimPostLewatBrowser($browser, "/umkm/kesepakatan/{$id}/pembatalan", ['alasan_pembatalan' => self::ALASAN_UMKM]);

                // Langkah 7: periksa respons.
                $browser->assertSee($pesan);
                $this->bukti($browser, 'TC_PBI27_007_'.str_replace(' ', '_', $status));
            }

            foreach ($kasus as $status => [$id]) {
                $this->assertSame($sebelum[$status], $this->pengajuan($id)->count(), "Tidak boleh ada pengajuan baru untuk kesepakatan {$status}.");
                $this->assertSame(0, $this->pengajuan($id)->filter(fn ($c) => $c->status->value === 'pending')->count(), "Tidak boleh ada pengajuan pending untuk kesepakatan {$status}.");
            }
        });
    }
}
