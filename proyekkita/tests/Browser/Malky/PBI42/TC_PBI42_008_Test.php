<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-008 | Exception - Validasi gagal | Negatif
 * Perubahan material yang gagal validasi tidak mengirim notifikasi
 */
class TC_PBI42_008_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_008_validasi_gagal_tidak_memberi_tahu(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: ubah deskripsi dan target penyelesaian (hari ini + 5, sebelum tenggat hari ini + 7)
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->clear('description')->type('description', self::DESKRIPSI_BARU);
            $this->isiTanggal($browser, 'target_completion_date', now()->addDays(5));

            // Langkah 4: simpan, tetap di halaman Ubah Proyek dengan pesan validasi
            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Target penyelesaian harus setelah tenggat lamaran.', 15)
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui");

            // Langkah 5: Batal, Proyek Saya tidak menampilkan pesan pelamar diberi tahu
            $browser->clickAndWaitForReload('@batal-ubah')
                ->assertPathIs('/umkm/proyek')
                ->assertDontSee('pelamar diberi tahu');

            // Deskripsi tidak berubah: dibuka lagi lewat tombol Ubah Proyek
            $this->bukaUbahProyek($browser, $project)
                ->assertInputValue('description', self::DESKRIPSI);
        });
    }
}
