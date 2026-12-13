<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-002 (Positif) - Admin, UMKM, dan kandidat hanya melihat notifikasi miliknya.
 *
 * Precondition (aktivitas lewat UI):
 *   - UMKM: notifikasi verifikasi (Admin memverifikasi) dan lamaran baru (kandidat melamar proyeknya);
 *   - Admin: "Proyek baru menunggu moderasi: {judul}" (UMKM mengajukan proyek);
 *   - Kandidat: satu notifikasi data uji (belum ada aktivitas yang mengirim notifikasi ke kandidat tanpa
 *     menyiapkan kesepakatan).
 * Expected    : Halaman Notifikasi terbuka untuk ketiga peran dan masing-masing hanya menampilkan notifikasi
 *               milik akun tersebut.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-002')]
class TC_PBI41_002_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_002_setiap_peran_hanya_melihat_notifikasi_sendiri(): void
    {
        $this->browse(function (Browser $browser) {
            $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
            $proyek = $this->siapkanProyekTerbit($browser, $umkm, 'Desain Menu Musiman Kedai', 1);
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $this->lamar($browser, $kandidat, $proyek);

            $pesanAdmin = "Proyek baru menunggu moderasi: {$proyek['judul']}";
            $pesanUmkm = "{$kandidat['nama']} melamar proyek {$proyek['judul']}.";
            $pesanKandidat = "Notifikasi uji {$this->kodeTc} untuk kandidat ({$this->stempel}).";
            $this->buatNotifikasiUji($this->idPengguna($kandidat), 1, 1, ['pesan' => fn () => $pesanKandidat]);

            $akun = [
                'admin' => [$this->akunAdmin(), $pesanAdmin],
                'umkm' => [$umkm, $pesanUmkm],
                'kandidat' => [$kandidat, $pesanKandidat],
            ];

            // Langkah 1-3: login per peran, buka Notifikasi, amati daftar.
            foreach ($akun as $peran => [$data, $milikSendiri]) {
                $this->masuk($browser, $data);
                $browser->clickLink('Notifikasi')
                    ->waitForLocation('/notifikasi', 20)
                    ->waitFor('@daftar-notifikasi', 20)
                    ->assertSeeIn('@daftar-notifikasi', $milikSendiri);

                $milikAkun = $this->pesanMilik($this->idPengguna($data));
                foreach ($this->pesanTampil($browser) as $tampil) {
                    $this->assertContains($tampil, $milikAkun, "{$peran} melihat notifikasi yang bukan miliknya: {$tampil}");
                }
                foreach ($akun as $lain => [, $pesanLain]) {
                    if ($lain !== $peran) {
                        $browser->assertDontSee($pesanLain);
                    }
                }
                $this->bukti($browser, "TC_PBI41_002_{$peran}");
                $this->keluar($browser);
            }
        });
    }
}
