<?php

namespace Tests\Browser\habib\PBI30;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-006 (Dusk): Pengecekan kesepakatan berstatus Selesai.
 * Kesepakatan Selesai menampilkan riwayat progres lengkap dalam mode baca saja: tidak ada
 * form maupun tombol ubah/hapus pada laporan mana pun.
 * [Acceptance Criteria] AC-30.3 (BR-30-04).
 */
class TC_PBI30_006_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_006_kesepakatan_selesai_baca_saja(): void
    {
        $agreement = $this->makeAgreement(AgreementStatus::Completed);
        $agreement->progressUpdates()->create(['percentage' => 50, 'note' => 'Separuh pekerjaan selesai.']);
        $agreement->progressUpdates()->create(['percentage' => 100, 'note' => 'Pekerjaan selesai seluruhnya.']);
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement, 'completed')
                ->assertSee('Selesai')
                ->assertSeeIn('@riwayat-progres', '2 pembaruan')
                ->assertSeeIn('@riwayat-progres', 'Progres 100%')
                ->assertSeeIn('@riwayat-progres', 'Progres 50%')
                ->assertMissing('@form-progres')
                ->assertMissing('@kirim-progres')
                ->screenshot('TC_PBI30_006_selesai_baca_saja');
        });
    }
}
