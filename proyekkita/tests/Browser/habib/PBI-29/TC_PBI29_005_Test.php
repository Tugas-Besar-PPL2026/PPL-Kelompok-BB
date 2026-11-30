<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-005: Pengecekan validasi format persentase.
 * Persentase dikosongkan atau berupa bilangan desimal ditolak.
 */
class TC_PBI29_005_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_005_persentase_kosong_atau_desimal_ditolak(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => '', 'note' => 'Uji persentase kosong.',
            ])
            ->assertSessionHasErrors(['percentage' => 'Persentase penyelesaian wajib diisi.']);

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50.5, 'note' => 'Uji persentase desimal.',
            ])
            ->assertSessionHasErrors(['percentage' => 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.']);

        $this->assertDatabaseCount('progress_updates', 2);
    }
}

