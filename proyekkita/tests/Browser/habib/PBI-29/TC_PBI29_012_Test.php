<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-012 (Dusk): Pengecekan hak akses UMKM.
 * UMKM tidak memiliki form progres kandidat (dicek lewat halaman UMKM-nya sendiri yang sah) dan
 * tidak dapat membuka URL kandidat secara langsung (403); pengiriman POST langsung tetap diperiksa
 * lewat klien HTTP karena tidak ada tombol UI yang bisa diklik UMKM untuk route kandidat tersebut.
 */
class TC_PBI29_012_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;
    use MemantauProgresE2E;

    public function test_TC_PBI29_012_umkm_tidak_memiliki_akses_ke_route_progres_kandidat(): void
    {
        $agreement = $this->makeAgreement();
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            // Lewat menunya sendiri: UMKM boleh melihat detail kesepakatannya, tapi tidak ada form progres kandidat.
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertMissing('@form-progres')
                ->assertMissing('@kirim-progres')
                ->screenshot('TC_PBI29_012_umkm_tanpa_form');

            // URL kandidat dibuka langsung sebagai UMKM: ditolak.
            $browser->visit(route('kandidat.kesepakatan.show', $agreement))
                ->assertSee('403')
                ->screenshot('TC_PBI29_012_umkm_akses_langsung_ditolak');
        });

        $this->disableCsrf();
        $this->actingAs($umkm)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50, 'note' => 'Uji akses UMKM.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('progress_updates', 0);
    }
}
