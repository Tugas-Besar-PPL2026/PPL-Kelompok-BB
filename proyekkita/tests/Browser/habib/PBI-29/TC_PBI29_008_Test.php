<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-008: Pengecekan batas panjang catatan progres.
 * Batas atas catatan: 2000 karakter diterima, 2001 karakter ditolak.
 */
class TC_PBI29_008_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_008_batas_panjang_catatan_2000_dan_2001(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 50, 'note' => str_repeat('a', 2000),
            ])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('progress_updates', ['percentage' => 50, 'note' => str_repeat('a', 2000)]);

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 60, 'note' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors(['note' => 'Catatan progres maksimal 2000 karakter.']);

        $this->assertDatabaseCount('progress_updates', 3);
    }
}

