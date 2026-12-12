<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-018: Pengecekan integritas data dan keamanan request.
 * Isian tambahan pada request diabaikan, request tanpa token CSRF ditolak, dan pelaporan
 * tidak dapat mengubah/menghapus laporan lama (tidak ada route ubah/hapus).
 *
 * CSRF SENGAJA dibiarkan aktif pada test ini (tidak memanggil disableCsrf()), karena salah satu
 * skenario justru menguji bahwa request tanpa token ditolak 419. Request yang seharusnya berhasil
 * diberi token sesi palsu yang cocok (pola umum pengujian CSRF Laravel).
 */
class TC_PBI29_018_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_018_isian_tambahan_diabaikan(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $other = $this->makeAgreement();

        $this->actingAs($this->candidateOf($agreement))
            ->withSession(['_token' => 'test-token'])
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                '_token' => 'test-token',
                'percentage' => 50,
                'note' => 'Uji field tambahan.',
                'id' => 999,
                'agreement_id' => $other->id,
                'created_at' => '2020-01-01 00:00:00',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        $this->assertDatabaseHas('progress_updates', ['agreement_id' => $agreement->id, 'percentage' => 50]);
        $this->assertDatabaseMissing('progress_updates', ['agreement_id' => $other->id]);
        $this->assertDatabaseCount('progress_updates', 3);
    }

    public function test_TC_PBI29_018_request_tanpa_token_csrf_ditolak(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 55, 'note' => 'Uji tanpa CSRF.',
            ])->assertStatus(419);

        $this->assertDatabaseMissing('progress_updates', ['percentage' => 55]);
        $this->assertDatabaseCount('progress_updates', 2);
    }

    public function test_TC_PBI29_018_tidak_ada_route_ubah_atau_hapus_laporan_progres(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $url = route('kandidat.kesepakatan.progres.store', $agreement);
        $this->actingAs($this->candidateOf($agreement))->put($url, ['percentage' => 99])->assertMethodNotAllowed();
        $this->actingAs($this->candidateOf($agreement))->patch($url, ['percentage' => 99])->assertMethodNotAllowed();
        $this->actingAs($this->candidateOf($agreement))->delete($url)->assertMethodNotAllowed();

        $this->assertDatabaseCount('progress_updates', 2);
    }
}

