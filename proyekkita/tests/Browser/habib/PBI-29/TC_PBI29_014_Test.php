<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-014 (Dusk): Pengecekan akses tanpa login (tamu).
 * Tamu (belum login) diarahkan ke halaman login dan tidak dapat mengirim laporan progres.
 */
class TC_PBI29_014_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_014_tamu_diarahkan_ke_login(): void
    {
        $agreement = $this->makeAgreement();

        $this->browse(function (Browser $browser) use ($agreement) {
            $browser->visit(route('kandidat.kesepakatan.show', $agreement))
                ->waitForLocation('/login')
                ->assertPathIs('/login')
                ->screenshot('TC_PBI29_014_tamu_ke_login');
        });

        $this->disableCsrf();
        $this->post(route('kandidat.kesepakatan.progres.store', $agreement), [
            'percentage' => 50, 'note' => 'Uji akses tamu.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('progress_updates', 0);
    }
}
