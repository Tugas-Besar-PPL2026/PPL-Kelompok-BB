<?php

namespace Tests\Browser\Aisyah\PBI28;

use App\Enums\PaymentStatus;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-008 (Positif) - Riwayat progres, penyerahan hasil, revisi, dan pembayaran tetap tersimpan.
 *
 * Precondition (lewat UI): 2 laporan progres (PBI-29), 1 penyerahan hasil (PBI-31) dengan 1 catatan revisi
 *               (PBI-32), lalu UMKM mengajukan pembatalan (PBI-27). 1 pembayaran Dikonfirmasi Diterima disiapkan
 *               langsung di database testing (belum ada alur UI konfirmasi pembayaran).
 * Expected    : Seluruh riwayat tetap tampil (baca saja). Jumlah baris progress_updates, submissions,
 *               revision_requests, dan payments tidak berkurang.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-008')]
class TC_PBI28_008_Test extends TanggapanPembatalanDuskTestCase
{
    private const PROGRES = [
        30 => 'Riset menu musiman dan moodboard selesai.',
        60 => 'Dua alternatif tata letak menu sudah dibuat.',
    ];

    private const CATATAN_REVISI = 'Mohon perbesar foto menu utama dan ganti warna judul.';

    public function test_TC_PBI28_008_riwayat_tetap_tersimpan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            $this->laporkanProgres($browser, $data['kandidat'], $id, self::PROGRES);
            $this->serahkanHasil($browser, $data['kandidat'], $id);
            $this->mintaRevisi($browser, $data['umkm'], $id, self::CATATAN_REVISI);
            $this->aturPembayaranLangsung($id, [1 => PaymentStatus::Confirmed]);
            $this->ajukanSebagai($browser, $data['umkm'], $id, self::ALASAN_UMKM);

            $sebelum = $this->jumlahRiwayat($id);
            $this->assertSame(['progress_updates' => 2, 'submissions' => 1, 'revision_requests' => 1, 'payments' => 1], $sebelum, 'Precondition riwayat lengkap.');

            // Langkah 1-6: kandidat menyetujui pembatalan.
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);
            $this->pilihTanggapan($browser, 'setujui');
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DISETUJUI)
                ->assertSeeIn('@dampak-pembatalan', '(dikonfirmasi diterima) tetap tersimpan');
            $this->bukti($browser, 'TC_PBI28_008_pembayaran');

            // Langkah 7a: detail kesepakatan, riwayat progres (baca saja).
            $this->bukaDetailLewatUrl($browser, 'kandidat', $id)
                ->assertSeeIn('@riwayat-progres', '2 pembaruan')
                ->assertSeeIn('@riwayat-progres', self::PROGRES[30])
                ->assertSeeIn('@riwayat-progres', self::PROGRES[60])
                ->assertMissing('@form-progres');
            $this->bukti($browser, 'TC_PBI28_008_progres');

            // Langkah 7b: riwayat versi penyerahan dan catatan revisi (baca saja).
            $browser->visit("/kandidat/kesepakatan/{$id}/penyerahan")
                ->waitForText('Versi 1', 20)
                ->assertSee(self::CATATAN_REVISI)
                ->assertMissing('@form-penyerahan');
            $this->bukti($browser, 'TC_PBI28_008_versi');

            $this->assertSame('cancelled', $this->statusKesepakatan($id));
            $this->assertSame($sebelum, $this->jumlahRiwayat($id), 'Jumlah baris riwayat tidak berkurang.');
            $this->assertSame([1 => 'confirmed'], $this->statusPembayaran($id), 'Pembayaran yang dikonfirmasi tetap.');
        });
    }
}
