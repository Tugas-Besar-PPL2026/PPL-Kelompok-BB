<?php

namespace Tests\Browser\Malky\PBI23;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-006 | Read - Notifikasi penutupan | Positif
 * Pelamar yang belum diputuskan menerima notifikasi, pelamar diterima tidak
 * Baru bisa dijalankan setelah PBI-41 (menu Notifikasi) di-merge. Sebelum itu test ini dilewati (skipped).
 */
class TC_PBI23_006_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_006_pelamar_belum_diputuskan_menerima_notifikasi_penutupan(): void
    {
        if (! Route::has('notifikasi.index')) {
            $this->markTestSkipped('Menu Notifikasi (PBI-41) belum di-merge.');
        }

        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $dimas = User::where('email', 'dimas@kandidat.test')->firstOrFail();
        $fajar = User::where('email', 'fajar@kandidat.test')->firstOrFail();
        $pesan = $this->pesanNotifikasi('Kebutuhan proyek sudah terpenuhi');

        $this->browse(function (Browser $browser) use ($umkm, $project, $dimas, $fajar, $pesan) {
            // Langkah 2-3: UMKM menutup proyek lalu keluar
            $this->tutupProyek($this->masuk($browser, $umkm), $project, 'Kebutuhan proyek sudah terpenuhi');
            $this->keluar($browser);

            // Langkah 4: notifikasi Dimas (Menunggu Keputusan)
            $this->masuk($browser, $dimas)
                ->clickLink('Notifikasi')
                ->waitForText($pesan, 15)
                ->assertSee($pesan);
            $this->keluar($browser);

            // Langkah 5: notifikasi Fajar (Diterima)
            $this->masuk($browser, $fajar)
                ->clickLink('Notifikasi')
                ->pause(1000)
                ->assertDontSee($pesan);
        });

        // Tepat satu pesan untuk Dimas, tidak ada untuk Fajar
        $this->assertSame(1, Notification::where('user_id', $dimas->id)->where('message', $pesan)->count());
        $this->assertSame(0, Notification::where('user_id', $fajar->id)->where('message', $pesan)->count());
    }
}
