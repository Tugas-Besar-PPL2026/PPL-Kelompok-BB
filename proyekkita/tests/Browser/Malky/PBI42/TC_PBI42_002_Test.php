<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-002 | UI - Panel saat kolom material diubah | Positif
 * Panel menampilkan penerima dan pratinjau saat deskripsi diubah, lalu kembali saat dikembalikan
 */
class TC_PBI42_002_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_002_panel_mengikuti_perubahan_deskripsi(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);

            // Penanda di window: kalau halaman dimuat ulang, penanda ini hilang.
            $browser->script('window.penandaPbi42 = true;');

            // Langkah 3: ubah deskripsi
            $browser->clear('description')->type('description', self::DESKRIPSI_BARU);
            $this->assertTigaPenerima($browser)
                ->assertSeeIn('@pratinjau-pesan', self::PESAN_DESKRIPSI);

            // Langkah 4: kembalikan deskripsi ke teks semula
            $browser->clear('description')->type('description', self::DESKRIPSI)
                ->waitUntilMissing('@jumlah-penerima');
            $this->assertPanelTanpaMaterial($browser);

            $this->assertTrue($browser->script('return window.penandaPbi42 === true;')[0], 'Halaman dimuat ulang.');
        });
    }
}
