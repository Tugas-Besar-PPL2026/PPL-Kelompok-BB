<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-012: Pengecekan hak akses UMKM.
 * UMKM tidak memiliki form progres kandidat dan tidak dapat mengirim laporan progres
 * (route berada di grup middleware role:kandidat -> 403, lihat M14).
 */
class TC_PBI29_012_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_012_umkm_tidak_memiliki_akses_ke_route_progres_kandidat(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();
        $umkm = $this->umkmOf($agreement);

        $this->actingAs($umkm)
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertForbidden();

        $this->actingAs($umkm)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50, 'note' => 'Uji akses UMKM.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('progress_updates', 0);
    }
}

