<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-010 (Dusk): Pengecekan kepemilikan data kesepakatan.
 * UMKM tidak dapat membuka kesepakatan milik UMKM lain, atau ID kesepakatan yang tidak ada.
 * [Acceptance Criteria] AC-30.5 (BR-30-02).
 *
 * Catatan: excel mengharapkan 404 untuk kesepakatan milik UMKM lain. AgreementPolicy::manage
 * (dipakai sejak PBI-26) sengaja mengembalikan 403 untuk bukan pemilik, lihat komentarnya:
 * "Bukan pemilik -> 403." Tes ini memeriksa perilaku yang sungguh diterapkan; mengubahnya ke 404
 * berarti mengubah perilaku PBI-26 untuk peran UMKM di luar cakupan PBI-30.
 */
class TC_PBI30_010_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_010_bukan_pemilik_dan_id_tidak_ada(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $other = $this->makeOtherUmkm();

        $this->browse(function (Browser $browser) use ($other, $agreement) {
            $browser->loginAs($other)
                ->visit(route('umkm.kesepakatan.show', $agreement))
                ->assertSee('403')
                ->screenshot('TC_PBI30_010_bukan_pemilik')
                ->visit(route('umkm.kesepakatan.show', 999999))
                ->assertSee('404')
                ->screenshot('TC_PBI30_010_id_tidak_ada');
        });
    }
}
