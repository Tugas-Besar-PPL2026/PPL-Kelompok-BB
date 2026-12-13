<?php

namespace Tests\Browser\Malky\PBI42;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\NotifikasiPerubahanDuskTestCase;

/**
 * TC-PBI42-009 | Create - Perubahan jadwal | Positif
 * Tenggat dan target diubah sekaligus, pratinjau menyebut kedua kolom
 */
class TC_PBI42_009_Test extends NotifikasiPerubahanDuskTestCase
{
    public function test_tc_pbi42_009_perubahan_tenggat_dan_target(): void
    {
        [$umkm, $project] = $this->siapkanProyekDenganPelamar();

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            // Langkah 3: ubah tenggat (hari ini + 14) dan target (hari ini + 45), periksa pratinjau
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);
            $this->isiTanggal($browser, 'application_deadline', now()->addDays(14));
            $this->isiTanggal($browser, 'target_completion_date', now()->addDays(45));

            $browser->waitFor('@pratinjau-pesan')
                ->assertSeeIn('@pratinjau-pesan', self::PESAN_JADWAL);

            // Langkah 4: simpan
            $this->simpanDanTunggu($browser, 'Perubahan proyek disimpan. 3 pelamar diberi tahu.');
        });
    }
}
