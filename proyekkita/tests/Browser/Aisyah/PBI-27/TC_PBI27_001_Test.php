<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-001 (Positif) - UMKM mengajukan pembatalan dengan alasan valid.
 *
 * Precondition : UMKM & kandidat terikat satu kesepakatan Aktif (proyek "Desain Menu Musiman Kedai"),
 *                belum ada pengajuan Menunggu Tanggapan. Dibuat lewat UI.
 * Expected     : Pesan 'Pengajuan pembatalan berhasil dikirim dan menunggu tanggapan {nama kandidat}.'.
 *                Detail menampilkan status Menunggu Tanggapan, nama pengaju, alasan, waktu; tombol
 *                'Ajukan Pembatalan' hilang. Tepat 1 baris pending, requested_by = UMKM, responded_at NULL.
 *                Status kesepakatan tetap Aktif.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-001')]
class TC_PBI27_001_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_001_umkm_berhasil_mengajukan_pembatalan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1-4: login sebagai UMKM, diarahkan ke Profil Usaha.
            $this->masuk($browser, $data['umkm']);

            // Langkah 5: menu Kesepakatan, buka detail kesepakatan uji.
            $this->bukaDetailLewatMenu($browser, 'umkm', $id)
                ->assertSeeIn('@status-kesepakatan', 'Aktif');

            // Langkah 6-7: klik Ajukan Pembatalan, baca konsekuensi, isi alasan.
            $this->bukaDialogPembatalan($browser)
                ->assertSeeIn('@dialog-pembatalan', 'Pembatalan berlaku setelah disetujui kandidat')
                ->assertSeeIn('@dialog-pembatalan', 'Dibatalkan');
            $this->isiAlasan($browser, self::ALASAN_UMKM);

            // Langkah 8: Kirim Pengajuan.
            $this->kirimPengajuan($browser);

            // Langkah 9: amati pesan dan detail kesepakatan.
            $browser->assertSee("Pengajuan pembatalan berhasil dikirim dan menunggu tanggapan {$data['kandidat']['nama']}.")
                ->assertSeeIn('@status-pengajuan-pembatalan', 'Menunggu Tanggapan')
                ->assertSeeIn('@pengaju-pembatalan', $data['umkm']['usaha'])
                ->assertSeeIn('@alasan-pengajuan-pembatalan', self::ALASAN_UMKM)
                ->assertSeeIn('@waktu-pengajuan-pembatalan', $this->tanggalTampil(now()))
                ->assertMissing('@ajukan-pembatalan')
                ->assertSeeIn('@status-kesepakatan', 'Aktif');
            $this->bukti($browser, 'TC_PBI27_001');

            // Verifikasi data pengajuan (hanya membaca).
            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan, 'Harus tersimpan tepat 1 baris agreement_cancellations.');
            $this->assertSame('pending', $pengajuan[0]->status->value);
            $this->assertSame($this->idPengguna($data['umkm']), (int) $pengajuan[0]->requested_by);
            $this->assertNull($pengajuan[0]->responded_at);
            $this->assertSame('active', $this->statusKesepakatan($id), 'Status kesepakatan tetap Aktif.');
        });
    }
}
