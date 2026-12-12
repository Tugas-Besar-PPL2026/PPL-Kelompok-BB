<?php

namespace Tests\Browser\Aisyah\PBI28;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-007 (Negatif) - Dua tanggapan bersamaan dengan keputusan berbeda.
 *
 * Simulasi request bersamaan (sesuai precondition "pengujian lewat automated test"):
 *   1. Kandidat membuka halaman Permintaan Pembatalan dan memilih Setujui di browser (belum dikirim).
 *   2. Proses PHP terpisah (tests/Browser/Aisyah/support/simulasi_tanggapan_bersamaan.php) menyimpan tanggapan
 *      Tolak lewat AgreementCancellationService dan menahan transaksinya, sehingga baris terkunci.
 *   3. Kandidat menekan Kirim Tanggapan selagi baris masih terkunci: request menunggu kunci dilepas, lalu membaca
 *      ulang status pengajuan yang sudah Ditolak.
 * Hanya bermakna di MySQL (SQLite tidak mendukung lockForUpdate), di SQLite test ini Blocked.
 *
 * Expected : Hanya keputusan pertama (Tolak) yang tersimpan; tanggapan Setujui mendapat
 *            'Pengajuan pembatalan ini sudah ditanggapi.'. Kesepakatan tetap Aktif.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-007')]
class TC_PBI28_007_Test extends TanggapanPembatalanDuskTestCase
{
    private const DETIK_TAHAN = 4;

    public function test_TC_PBI28_007_tanggapan_bersamaan_hanya_satu(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->blocked('simulasi penguncian baris hanya dapat dijalankan di MySQL (database dusk sedang memakai '.DB::connection()->getDriverName().').');
        }

        $this->browse(function (Browser $browser) {
            $data = $this->siapkanPengajuanMenunggu($browser, 'umkm');
            $id = $data['kesepakatan'];
            $kandidatId = $this->idPengguna($data['kandidat']);

            // Kandidat menyiapkan tanggapan Setujui di browser (belum dikirim).
            $this->masuk($browser, $data['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);
            $this->pilihTanggapan($browser, 'setujui');

            // Langkah 1: proses lain menyimpan tanggapan Tolak tepat setelah pemeriksaan status pending.
            $proses = $this->jalankanTanggapanTolak($id, $kandidatId, $data['pengajuan'], $penanda);

            try {
                // Langkah 2: kirim tanggapan Setujui selagi baris masih terkunci.
                $this->kirimTanggapan($browser, 30 + self::DETIK_TAHAN);
                $proses->wait();
            } finally {
                @unlink($penanda);
            }

            $this->assertTrue($proses->isSuccessful(), 'Proses simulasi gagal: '.$proses->getErrorOutput().$proses->getOutput());

            // Langkah 3: periksa pesan, status pengajuan, dan kesepakatan.
            $browser->assertSee(self::PESAN_SUDAH_DITANGGAPI)
                ->assertSeeIn('@keputusan-tanggapan', 'Ditolak');
            $this->bukti($browser, 'TC_PBI28_007');

            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan);
            $this->assertSame('rejected', $pengajuan[0]->status->value, 'Hanya keputusan pertama (Tolak) yang tersimpan.');
            $this->assertSame(self::CATATAN_TOLAK_KANDIDAT, $pengajuan[0]->response_note);
            $this->assertSame('active', $this->statusKesepakatan($id), 'Kesepakatan tetap Aktif.');
            $this->assertSame([], $this->pesanNotifikasi($id, $this->idPengguna($data['umkm']), 'cancellation_approved'), 'Tidak ada notifikasi persetujuan.');
        });
    }

    /** Menjalankan skrip simulasi dan menunggu sampai tanggapan Tolak tertulis (baris terkunci). */
    private function jalankanTanggapanTolak(int $kesepakatanId, int $kandidatId, int $pengajuanId, ?string &$penanda): Process
    {
        $penanda = storage_path("framework/testing/tc_pbi28_007_{$this->stempel}.flag");
        @mkdir(dirname($penanda), 0777, true);
        @unlink($penanda);

        // Proses anak memakai koneksi database yang sama dengan test (database dusk).
        $koneksi = config('database.connections.'.config('database.default'));
        $env = [
            'DB_CONNECTION' => config('database.default'),
            'DB_HOST' => (string) ($koneksi['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($koneksi['port'] ?? '3306'),
            'DB_DATABASE' => (string) $koneksi['database'],
            'DB_USERNAME' => (string) ($koneksi['username'] ?? ''),
            'DB_PASSWORD' => (string) ($koneksi['password'] ?? ''),
        ];

        $proses = new Process([
            PHP_BINARY,
            base_path('tests/Browser/Aisyah/support/simulasi_tanggapan_bersamaan.php'),
            base_path(),
            (string) $kesepakatanId,
            (string) $kandidatId,
            (string) $pengajuanId,
            self::CATATAN_TOLAK_KANDIDAT,
            $penanda,
            (string) self::DETIK_TAHAN,
        ], base_path(), $env, null, 60);
        $proses->start();

        $batas = microtime(true) + 30;
        while (! file_exists($penanda)) {
            if (! $proses->isRunning() || microtime(true) > $batas) {
                $proses->stop();
                $this->fail('Proses simulasi tidak mengunci pengajuan: '.$proses->getErrorOutput().$proses->getOutput());
            }
            usleep(100_000);
        }

        return $proses;
    }
}
