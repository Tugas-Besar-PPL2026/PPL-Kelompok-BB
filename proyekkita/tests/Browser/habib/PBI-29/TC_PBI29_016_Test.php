<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-016: Pengecekan keadaan kosong (belum ada laporan progres).
 * Kesepakatan Aktif tanpa riwayat menampilkan keadaan kosong yang jelas dan form tetap dapat dipakai.
 */
class TC_PBI29_016_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_016_keadaan_kosong_sebelum_ada_laporan(): void
    {
        $agreement = $this->makeAgreement();

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('0 pembaruan')
            ->assertSee('Belum ada pembaruan progres.')
            ->assertSee('Belum ada laporan sebelumnya.')
            ->assertSee('Kirim Pembaruan Progres');
    }
}

