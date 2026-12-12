<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-004: Pengecekan batas nilai persentase di luar rentang.
 * Persentase di bawah minimum (-1) dan di atas maksimum (101) ditolak.
 */
class TC_PBI29_004_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_004_persentase_di_luar_rentang_ditolak(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();
        $message = 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.';

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => -1, 'note' => 'Uji batas bawah persentase.',
            ])
            ->assertSessionHasErrors(['percentage' => $message]);

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 101, 'note' => 'Uji batas atas persentase.',
            ])
            ->assertSessionHasErrors(['percentage' => $message]);

        $this->assertDatabaseCount('progress_updates', 2);
    }
}

