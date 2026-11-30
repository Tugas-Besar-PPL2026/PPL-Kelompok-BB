<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-011: Pengecekan laporan dari halaman yang sudah usang (dua tab).
 * Halaman tab B masih menampilkan 'Sebelumnya 45%' padahal tab A sudah mengirim 70%;
 * pengiriman 60% dari tab B ditolak karena pembanding dibaca ulang dari server (BR-29-09),
 * bukan dari halaman yang sudah usang. Diuji berurutan sesuai M13 ("Feature test berurutan").
 */
class TC_PBI29_011_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_011_pembanding_persentase_dibaca_ulang_dari_server(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);

        // Tab A dan Tab B dibuka bersamaan, masing-masing melihat "Sebelumnya 45%".
        $this->actingAs($candidate)->get(route('kandidat.kesepakatan.show', $agreement))->assertSee('Sebelumnya 45%');

        // Tab A mengirim lebih dulu dan berhasil.
        $this->actingAs($candidate)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 70, 'note' => 'Katalog halaman 1-5 selesai.'])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        // Tab B tidak memuat ulang halaman (masih mengira progres terakhir 45%), lalu kirim 60%.
        $this->actingAs($candidate)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 60, 'note' => 'Menyusun halaman 6-8.'])
            ->assertSessionHas('error', 'Persentase tidak boleh lebih kecil dari progres sebelumnya (70%).');

        $this->assertDatabaseCount('progress_updates', 3);
        $this->actingAs($candidate)
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertSee('3 pembaruan')
            ->assertSee('Sebelumnya 70%');
    }
}

