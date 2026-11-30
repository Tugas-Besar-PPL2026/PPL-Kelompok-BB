<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-013: Pengecekan kepemilikan kesepakatan.
 * Kandidat lain (bukan pemilik kesepakatan) tidak dapat membuka atau mengirim laporan progres.
 * K-04: disepakati memakai AgreementPolicy::respond (403), konsisten dengan halaman detail PBI-26.
 */
class TC_PBI29_013_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_013_kandidat_lain_tidak_dapat_mengakses_kesepakatan(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();
        $kandidatB = User::create(['name' => 'Kandidat B', 'email' => 'kandidat-b@test.id', 'password' => 'password', 'role' => UserRole::Kandidat]);
        $kandidatB->candidateProfile()->create([
            'full_name' => 'Kandidat B', 'headline' => 'Desainer', 'university' => 'Universitas Demo',
            'major' => 'DKV', 'city' => 'Kota Bandung', 'summary' => 'Ringkasan diri',
        ]);

        $this->actingAs($kandidatB)
            ->get(route('kandidat.kesepakatan.index'))
            ->assertOk()
            ->assertDontSee('Redesain Katalog Digital & Label Kemasan');

        $this->actingAs($kandidatB)
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertForbidden();

        $this->actingAs($kandidatB)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50, 'note' => 'Uji akses kandidat lain.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('progress_updates', 0);
    }
}

