<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-002 (Positif) - Kandidat mengajukan pembatalan dengan alasan valid.
 *
 * Expected : Pesan 'Pengajuan pembatalan berhasil dikirim dan menunggu tanggapan {nama UMKM}.'.
 *            1 baris pending dengan requested_by = kandidat login. Status kesepakatan tetap Aktif.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-002')]
class TC_PBI27_002_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_002_kandidat_berhasil_mengajukan_pembatalan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1-4: login sebagai kandidat, diarahkan ke Profil & Portofolio.
            $this->masuk($browser, $data['kandidat']);

            // Langkah 5: menu Kesepakatan, buka detail kesepakatan uji.
            $this->bukaDetailLewatMenu($browser, 'kandidat', $id);

            // Langkah 6-8: Ajukan Pembatalan, isi alasan, Kirim Pengajuan.
            $this->bukaDialogPembatalan($browser)
                ->assertSeeIn('@dialog-pembatalan', 'Pembatalan berlaku setelah disetujui UMKM');
            $this->isiAlasan($browser, self::ALASAN_KANDIDAT);
            $this->kirimPengajuan($browser);

            // Langkah 9: amati pesan.
            $browser->assertSee("Pengajuan pembatalan berhasil dikirim dan menunggu tanggapan {$data['umkm']['usaha']}.")
                ->assertSeeIn('@status-pengajuan-pembatalan', 'Menunggu Tanggapan')
                ->assertSeeIn('@pengaju-pembatalan', $data['kandidat']['nama'])
                ->assertSeeIn('@alasan-pengajuan-pembatalan', self::ALASAN_KANDIDAT)
                ->assertMissing('@ajukan-pembatalan');
            $this->bukti($browser, 'TC_PBI27_002');

            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan);
            $this->assertSame('pending', $pengajuan[0]->status->value);
            $this->assertSame($this->idPengguna($data['kandidat']), (int) $pengajuan[0]->requested_by);
            $this->assertSame('active', $this->statusKesepakatan($id));
        });
    }
}
