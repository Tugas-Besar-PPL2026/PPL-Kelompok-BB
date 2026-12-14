<?php

namespace Tests\Browser\Malky;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Laravel\Dusk\Browser;

/**
 * Base class Dusk PBI-42 (Memberi Tahu Pelamar tentang Perubahan Material Proyek). File ini BUKAN test case.
 * Test case ada di folder PBI42, satu file untuk setiap TC-PBI42-001 sampai TC-PBI42-009.
 * Memakai data dan langkah yang sama dengan PBI-22 (Rina Kartika, Kopi Nusantara, pelamar Dimas, Salsa, Fajar, dan Wulan).
 */
abstract class NotifikasiPerubahanDuskTestCase extends UbahProyekDuskTestCase
{
    protected const HASIL_BARU = self::HASIL . "\n3 template unggahan Instagram";

    protected const TANPA_MATERIAL = 'Belum ada perubahan material. Pelamar tidak akan diberi tahu.';

    protected const TANPA_AKTIF = 'Belum ada pelamar aktif, jadi tidak ada notifikasi yang dikirim.';

    protected const JUMLAH_TIGA = '3 pelamar akan diberi tahu setelah perubahan disimpan.';

    protected const PESAN_DESKRIPSI = 'Proyek ' . self::JUDUL . ' diperbarui oleh Kopi Nusantara: deskripsi pekerjaan. Buka detail proyek untuk melihat perubahan.';

    protected const PESAN_JADWAL = 'Proyek ' . self::JUDUL . ' diperbarui oleh Kopi Nusantara: tenggat lamaran, target penyelesaian. Buka detail proyek untuk melihat perubahan.';

    protected const JUDUL_FOTO = 'Foto Produk Katalog Kopi Gayo';

    protected const DESKRIPSI_FOTO = 'Membutuhkan fotografer untuk memotret 12 produk kopi kemasan untuk katalog marketplace.';

    protected const DESKRIPSI_FOTO_BARU = 'Membutuhkan fotografer untuk memotret 12 produk kopi kemasan untuk katalog marketplace, termasuk 4 foto suasana kedai.';

    /** Precondition umum: Kopi Nusantara dengan proyek Dipublikasikan dan 4 pelamar (3 aktif, Wulan Ditolak). */
    protected function siapkanProyekDenganPelamar(?array $pelamar = null): array
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project, $pelamar);

        return [$umkm, $project];
    }

    /** Proyek Dipublikasikan kedua tanpa pelamar (TC-PBI42-007): tenggat hari ini + 10, target hari ini + 25, sekali bayar. */
    protected function buatProyekFotoTanpaPelamar(User $umkm): Project
    {
        return $this->buatProyekAwal($umkm, [
            'category_id' => $this->kategori('Fotografi Produk')->id,
            'title' => self::JUDUL_FOTO,
            'description' => self::DESKRIPSI_FOTO,
            'expected_output' => '12 foto produk resolusi tinggi format JPG',
            'application_deadline' => now()->addDays(10)->toDateString(),
            'target_completion_date' => now()->addDays(25)->toDateString(),
            'quota' => 1,
            'total_compensation' => 1500000,
            'status' => ProjectStatus::Published,
            'published_at' => now()->subDays(1),
        ], [
            [1500000, 'Dibayar penuh setelah 12 foto produk diserahkan dan disetujui'],
        ], ['Desain Kemasan']);
    }

    /** Panel Pelamar yang Diberi Tahu dalam keadaan awal: belum ada perubahan material. */
    protected function assertPanelTanpaMaterial(Browser $browser): Browser
    {
        return $browser->assertSeeIn('@panel-pelamar', self::TANPA_MATERIAL)
            ->assertMissing('@jumlah-penerima')
            ->assertMissing('@pratinjau-pesan');
    }

    /** Panel menampilkan 3 penerima (Dimas, Salsa, Fajar) beserta statusnya, tanpa Wulan dan Rizky. */
    protected function assertTigaPenerima(Browser $browser): Browser
    {
        $browser->waitFor('@jumlah-penerima')
            ->assertSeeIn('@jumlah-penerima', self::JUMLAH_TIGA)
            ->assertDontSeeIn('@panel-pelamar', self::TANPA_MATERIAL);

        foreach ([
            'Dimas Pratama' => ApplicationStatus::Pending,
            'Salsa Nabila' => ApplicationStatus::Shortlisted,
            'Fajar Ramadhan' => ApplicationStatus::Accepted,
        ] as $nama => $status) {
            $browser->assertSeeIn('@daftar-penerima', $nama)
                ->assertSeeIn('@daftar-penerima', $status->label());
        }

        return $browser->assertDontSeeIn('@panel-pelamar', 'Wulan Sari')
            ->assertDontSeeIn('@panel-pelamar', 'Rizky Hidayat');
    }

    /** Klik Simpan Perubahan lalu tunggu kembali ke Proyek Saya dengan pesan sukses. */
    protected function simpanDanTunggu(Browser $browser, string $pesan): Browser
    {
        return $this->tekan($browser, '@simpan-perubahan')
            ->waitForText($pesan, 15)
            ->assertPathIs('/umkm/proyek');
    }
}
