<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-003 (Dusk): Pengecekan batas nilai persentase yang valid.
 * Batas persentase valid: 0% diterima sebagai laporan pertama, 100% diterima; status kesepakatan tidak berubah.
 */
class TC_PBI29_003_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_003_batas_nilai_persentase_0_dan_100_diterima(): void
    {
        $agreement = $this->makeAgreement();
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $this->kirimProgres($browser, 0, 'Persiapan dimulai: brief dan aset UMKM sudah diterima.')
                ->assertSee('Pembaruan progres berhasil dikirim.');

            $this->kirimProgres($browser, 100, 'Seluruh desain label dan katalog selesai, siap diserahkan.')
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSeeIn('@riwayat-progres', '2 pembaruan')
                ->screenshot('TC_PBI29_003_batas_0_dan_100');

            $urutan = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] .rv-item .t1')].map(e => e.textContent.trim());"
            );
            $this->assertSame(['Progres 100%', 'Progres 0%'], $urutan);
        });

        $this->assertDatabaseCount('progress_updates', 2);
        $this->assertSame(AgreementStatus::Active, $agreement->fresh()->status);
    }
}
