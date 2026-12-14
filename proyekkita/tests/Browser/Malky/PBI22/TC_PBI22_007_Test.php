<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-007 | Exception - Urutan tanggal | Negatif
 * Tenggat lamaran diubah ke hari ini dan target penyelesaian sama dengan tenggat
 */
class TC_PBI22_007_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_007_tenggat_hari_ini_dan_target_sama_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);
            $this->isiTanggal($browser, 'application_deadline', now());
            $this->isiTanggal($browser, 'target_completion_date', now());

            $this->tekan($browser, '@simpan-perubahan')
                ->waitForText('Tenggat lamaran paling cepat besok.', 15)
                ->assertSee('Target penyelesaian harus setelah tenggat lamaran.')
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui")
                ->assertInputValue('title', self::JUDUL)
                ->assertInputValue('quota', '2');
        });

        $project->refresh();
        $this->assertSame(now()->addDays(7)->toDateString(), $project->application_deadline->toDateString());
        $this->assertSame(now()->addDays(30)->toDateString(), $project->target_completion_date->toDateString());
    }
}
