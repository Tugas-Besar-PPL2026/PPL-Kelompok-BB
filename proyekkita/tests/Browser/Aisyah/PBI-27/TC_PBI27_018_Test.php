<?php

namespace Tests\Browser\Aisyah\PBI27;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-018 (Negatif) - Penyimpanan gagal di tengah transaksi.
 *
 * Simulasi kegagalan database: sebelum pengajuan dikirim, dipasang trigger SEMENTARA pada tabel notifications
 * yang menggagalkan INSERT notifikasi pengajuan untuk kesepakatan uji ini saja. Artinya pengajuan sudah tertulis,
 * lalu penyimpanan notifikasi gagal. Trigger selalu dilepas lagi (finally + tearDown).
 * Expected : Transaksi dibatalkan: tidak ada pengajuan maupun notifikasi tersimpan.
 *            Muncul pesan 'Pengajuan pembatalan gagal disimpan. Silakan coba lagi.'
 */
#[Group('pbi27')]
#[Group('TC-PBI27-018')]
class TC_PBI27_018_Test extends PembatalanDuskTestCase
{
    private const TRIGGER = 'tc_pbi27_018_gagal_notifikasi';

    protected function tearDown(): void
    {
        $this->lepasPemicuGagal();

        parent::tearDown();
    }

    public function test_TC_PBI27_018_kegagalan_simpan_membatalkan_transaksi(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);

            // Langkah 1: simulasikan kegagalan saat menyimpan notifikasi setelah pengajuan tertulis.
            $this->pasangPemicuGagal($id);

            try {
                // Langkah 2: kirim pengajuan dengan alasan valid.
                $this->kirimPengajuan($browser);
            } finally {
                $this->lepasPemicuGagal();
            }

            // Langkah 3: periksa pesan, data pengajuan, dan notifikasi.
            $browser->assertSee('Pengajuan pembatalan gagal disimpan. Silakan coba lagi.')
                ->assertVisible('@ajukan-pembatalan');
            $this->bukti($browser, 'TC_PBI27_018');

            $this->assertCount(0, $this->pengajuan($id), 'Transaksi dibatalkan: tidak ada pengajuan tersimpan.');
            $this->assertSame(0, $this->jumlahNotifikasiPengajuan($id), 'Transaksi dibatalkan: tidak ada notifikasi tersimpan.');
            $this->assertSame('active', $this->statusKesepakatan($id));
        });
    }

    private function pasangPemicuGagal(int $kesepakatanId): void
    {
        $this->lepasPemicuGagal();

        $syarat = "NEW.type = 'cancellation_requested' AND NEW.related_id = {$kesepakatanId}";
        $pesan = 'Simulasi kegagalan database TC-PBI27-018';

        DB::unprepared(DB::connection()->getDriverName() === 'sqlite'
            ? 'CREATE TRIGGER '.self::TRIGGER." BEFORE INSERT ON notifications WHEN {$syarat} BEGIN SELECT RAISE(ABORT, '{$pesan}'); END;"
            : 'CREATE TRIGGER '.self::TRIGGER." BEFORE INSERT ON notifications FOR EACH ROW BEGIN IF {$syarat} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$pesan}'; END IF; END");
    }

    private function lepasPemicuGagal(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS '.self::TRIGGER);
    }
}
