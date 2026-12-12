<?php

namespace Tests\Browser\Aisyah\PBI27;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-010 (Negatif) - Kedua pihak mengajukan bersamaan (race) tetap menghasilkan satu pengajuan.
 *
 * Simulasi request bersamaan (sesuai precondition "pengujian lewat automated test"):
 *   1. UMKM membuka dialog dan mengisi alasan di browser.
 *   2. Proses PHP terpisah (tests/Browser/Aisyah/support/simulasi_pengajuan_bersamaan.php) mengajukan pembatalan
 *      atas nama kandidat dan menahan transaksinya, sehingga baris kesepakatan terkunci.
 *   3. UMKM menekan Kirim Pengajuan selagi baris masih terkunci: request UMKM menunggu kunci dilepas, lalu
 *      membaca pengajuan kandidat yang sudah tersimpan.
 * Hanya bermakna di MySQL (SQLite tidak mendukung lockForUpdate), di SQLite test ini Blocked.
 *
 * Expected : Pengajuan kedua ditolak 'Masih ada pengajuan pembatalan yang menunggu tanggapan.';
 *            hanya 1 pengajuan pending dan 1 notifikasi.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-010')]
class TC_PBI27_010_Test extends PembatalanDuskTestCase
{
    private const DETIK_TAHAN = 4;

    public function test_TC_PBI27_010_pengajuan_bersamaan_hanya_satu_tersimpan(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->blocked('simulasi penguncian baris hanya dapat dijalankan di MySQL (database dusk sedang memakai '.DB::connection()->getDriverName().').');
        }

        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // UMKM menyiapkan pengajuan di browser (belum dikirim).
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);

            // Langkah 1: proses lain menyimpan pengajuan kandidat dan menahan kunci baris kesepakatan.
            $proses = $this->jalankanPengajuanKandidat($id, $this->idPengguna($data['kandidat']), $penanda);

            try {
                // Langkah 2: kirim pengajuan UMKM selagi baris kesepakatan masih terkunci.
                $this->kirimPengajuan($browser, 30 + self::DETIK_TAHAN);
                $proses->wait();
            } finally {
                @unlink($penanda);
            }

            $this->assertTrue($proses->isSuccessful(), 'Proses simulasi gagal: '.$proses->getErrorOutput().$proses->getOutput());

            // Langkah 3: periksa pesan, jumlah pengajuan, dan notifikasi.
            $browser->assertSee('Masih ada pengajuan pembatalan yang menunggu tanggapan.');
            $this->bukti($browser, 'TC_PBI27_010');

            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan, 'Hanya boleh ada 1 pengajuan.');
            $this->assertSame('pending', $pengajuan[0]->status->value);
            $this->assertSame($this->idPengguna($data['kandidat']), (int) $pengajuan[0]->requested_by, 'Yang tersimpan adalah pengajuan proses lain (kandidat).');
            $this->assertSame(1, $this->jumlahNotifikasiPengajuan($id), 'Hanya boleh ada 1 notifikasi.');
        });
    }

    /** Menjalankan skrip simulasi dan menunggu sampai pengajuan kandidat tertulis (baris kesepakatan terkunci). */
    private function jalankanPengajuanKandidat(int $kesepakatanId, int $kandidatId, ?string &$penanda): Process
    {
        $penanda = storage_path("framework/testing/tc_pbi27_010_{$this->stempel}.flag");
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
            base_path('tests/Browser/Aisyah/support/simulasi_pengajuan_bersamaan.php'),
            base_path(),
            (string) $kesepakatanId,
            (string) $kandidatId,
            self::ALASAN_KANDIDAT,
            $penanda,
            (string) self::DETIK_TAHAN,
        ], base_path(), $env, null, 60);
        $proses->start();

        $batas = microtime(true) + 30;
        while (! file_exists($penanda)) {
            if (! $proses->isRunning() || microtime(true) > $batas) {
                $proses->stop();
                $this->fail('Proses simulasi tidak mengunci kesepakatan: '.$proses->getErrorOutput().$proses->getOutput());
            }
            usleep(100_000);
        }

        return $proses;
    }
}
