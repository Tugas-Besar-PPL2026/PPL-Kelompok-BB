<?php

namespace Tests\Browser\Malky\PBI42;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-005 | Read - Notifikasi di sisi kandidat | Positif
 * Kandidat membaca notifikasi perubahan dan melihat isi terbaru
 * Butuh menu Notifikasi dari PBI-41. Selama route notifikasi.index belum ada, test ini dilewati (skipped).
 */
class TC_PBI42_005_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_005_kandidat_membaca_notifikasi_perubahan(): void
    {
        if (! Route::has('notifikasi.index')) {
            $this->markTestSkipped('Menunggu PBI-41 (menu Notifikasi) di-merge.');
        }

        [$umkm, $project] = $this->siapkanProyekDenganPelamar();
        $dimas = User::where('email', 'dimas@kandidat.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($umkm, $project, $dimas) {
            // Langkah 2 dan 3: UMKM mengubah deskripsi, menyimpan, lalu keluar
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('description')->type('description', self::DESKRIPSI_BARU)
                ->waitFor('@jumlah-penerima');
            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan. 3 pelamar diberi tahu.');
            $this->keluar($browser);

            // Langkah 4 dan 5: Dimas masuk lalu membuka menu Notifikasi
            $this->masuk($browser, $dimas)
                ->clickLink('Notifikasi')
                ->waitForText(self::PESAN_DESKRIPSI, 15);

            // Langkah 6: Lamaran Saya, lalu Detail Proyek
            $browser->clickLink('Lamaran Saya')
                ->waitForText(self::JUDUL, 15)
                ->clickLink('Detail Proyek')
                ->waitForText(self::DESKRIPSI_BARU, 15);
        });
    }
}
