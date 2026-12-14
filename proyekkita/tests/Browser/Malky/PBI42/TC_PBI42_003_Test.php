<?php

namespace Tests\Browser\Malky\PBI42;

use App\Enums\ApplicationStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-003 | Exception - Pelamar tidak aktif | Negatif
 * Pelamar Ditolak dan Dibatalkan tidak masuk daftar penerima
 */
class TC_PBI42_003_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_003_pelamar_ditolak_dan_dibatalkan_tidak_diberi_tahu(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar([
            'Dimas Pratama' => ['dimas@kandidat.test', ApplicationStatus::Pending],
            'Salsa Nabila' => ['salsa@kandidat.test', ApplicationStatus::Shortlisted],
            'Fajar Ramadhan' => ['fajar@kandidat.test', ApplicationStatus::Accepted],
            'Wulan Sari' => ['wulan@kandidat.test', ApplicationStatus::Rejected],
            'Rizky Hidayat' => ['rizky@kandidat.test', ApplicationStatus::Cancelled],
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);

            // Langkah 3: ubah hasil yang diharapkan
            $browser->clear('expected_output')->type('expected_output', self::HASIL_BARU);
            $this->assertTigaPenerima($browser);

            // Langkah 4: simpan
            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan. 3 pelamar diberi tahu.');
        });
    }
}
