<?php

namespace Tests\Browser\Aisyah\PBI41;

use App\Models\Project;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-004 (Positif) - Filter Jenis Aktivitas Kesepakatan dan filter tanpa hasil.
 *
 * Precondition: akun kandidat (lewat UI) memiliki notifikasi jenis lamaran, kesepakatan, dan proyek, tanpa jenis
 *               pembayaran (data uji).
 * Input       : Jenis Kesepakatan, lalu Pembayaran.
 * Expected    : Filter Kesepakatan hanya menampilkan notifikasi kesepakatan (alamat memuat parameter filter).
 *               Filter Pembayaran menampilkan 'Tidak ada notifikasi untuk filter ini.'.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-004')]
class TC_PBI41_004_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_004_filter_jenis(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $userId = $this->idPengguna($kandidat);
            $jenis = [
                'lamaran' => ['type' => 'lamaran_status', 'related_type' => 'application'],
                'kesepakatan' => ['type' => 'kesepakatan_dikirim', 'related_type' => 'agreement'],
                'proyek' => ['type' => 'perubahan_proyek', 'related_type' => Project::class],
            ];
            $pesan = [];
            foreach ($jenis as $nama => $opsi) {
                $pesan[$nama] = array_map(fn ($n) => "Notifikasi {$nama} {$n} {$this->kodeTc} ({$this->stempel}).", [1, 2]);
                $this->buatNotifikasiUji($userId, 2, 1, $opsi + ['pesan' => fn (int $n) => $pesan[$nama][$n - 1]]);
            }

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $kandidat);
            $this->bukaLewatLonceng($browser);
            $this->assertCount(6, $this->pesanTampil($browser));

            // Langkah 6: pilih Jenis Aktivitas Kesepakatan.
            $browser->waitForReload(fn (Browser $b) => $b->select('@filter-jenis', 'kesepakatan'), 20)
                ->assertQueryStringHas('jenis', 'kesepakatan');
            $tampil = $this->pesanTampil($browser);
            sort($tampil);
            $this->assertSame($pesan['kesepakatan'], $tampil, 'Hanya notifikasi kesepakatan yang tampil.');
            $this->assertSame(['Kesepakatan'], array_values(array_unique($this->jenisTampil($browser))));
            $this->bukti($browser, 'TC_PBI41_004_kesepakatan');

            // Langkah 7: pilih Jenis Aktivitas Pembayaran.
            $browser->waitForReload(fn (Browser $b) => $b->select('@filter-jenis', 'pembayaran'), 20)
                ->assertQueryStringHas('jenis', 'pembayaran')
                ->assertSeeIn('@notifikasi-kosong', 'Tidak ada notifikasi untuk filter ini.')
                ->assertMissing('@daftar-notifikasi');
            $this->bukti($browser, 'TC_PBI41_004_pembayaran');
        });
    }
}
