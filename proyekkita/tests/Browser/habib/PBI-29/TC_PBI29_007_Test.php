<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-007: Pengecekan validasi catatan progres wajib diisi.
 * Catatan progres dikosongkan atau hanya berisi spasi ditolak dan isian persentase dipertahankan.
 */
class TC_PBI29_007_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_007_catatan_kosong_atau_hanya_spasi_ditolak(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 60, 'note' => ''])
            ->assertSessionHasErrors(['note' => 'Catatan progres wajib diisi.'])
            ->assertSessionHasInput('percentage', 60);

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 60, 'note' => '     '])
            ->assertSessionHasErrors(['note' => 'Catatan progres wajib diisi.'])
            ->assertSessionHasInput('percentage', 60);

        $this->assertDatabaseCount('progress_updates', 2);
    }
}

