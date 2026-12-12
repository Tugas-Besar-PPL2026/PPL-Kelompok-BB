<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-014: Pengecekan akses tanpa login (tamu).
 * Tamu (belum login) diarahkan ke halaman login dan tidak dapat mengirim laporan progres.
 */
class TC_PBI29_014_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_014_tamu_diarahkan_ke_login(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();

        $this->get(route('kandidat.kesepakatan.show', $agreement))->assertRedirect(route('login'));

        $this->post(route('kandidat.kesepakatan.progres.store', $agreement), [
            'percentage' => 50, 'note' => 'Uji akses tamu.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('progress_updates', 0);
    }
}

