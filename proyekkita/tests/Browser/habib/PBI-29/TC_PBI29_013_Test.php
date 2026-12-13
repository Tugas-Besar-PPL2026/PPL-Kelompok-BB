<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-013 (Dusk): Pengecekan kepemilikan kesepakatan.
 * Kandidat lain (bukan pemilik kesepakatan) tidak dapat membuka atau mengirim laporan progres.
 */
class TC_PBI29_013_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_013_kandidat_lain_tidak_dapat_mengakses_kesepakatan(): void
    {
        $agreement = $this->makeAgreement();
        $kandidatB = User::create(['name' => 'Kandidat B', 'email' => 'kandidat-b@test.id', 'password' => 'password', 'role' => UserRole::Kandidat]);
        $kandidatB->candidateProfile()->create([
            'full_name' => 'Kandidat B', 'headline' => 'Desainer', 'university' => 'Universitas Demo',
            'major' => 'DKV', 'city' => 'Kota Bandung', 'summary' => 'Ringkasan diri',
        ]);

        $this->browse(function (Browser $browser) use ($kandidatB, $agreement) {
            $this->bukaDaftarKandidatViaMenu($browser, $kandidatB)
                ->assertDontSee('Redesain Katalog Digital & Label Kemasan')
                ->screenshot('TC_PBI29_013_daftar_kandidat_b');

            $browser->visit(route('kandidat.kesepakatan.show', $agreement))
                ->assertSee('403')
                ->screenshot('TC_PBI29_013_akses_langsung_ditolak');
        });

        $this->disableCsrf();
        $this->actingAs($kandidatB)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50, 'note' => 'Uji akses kandidat lain.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('progress_updates', 0);
    }
}
