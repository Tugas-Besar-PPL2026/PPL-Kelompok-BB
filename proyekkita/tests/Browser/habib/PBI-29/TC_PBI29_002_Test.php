<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-002: Pengecekan pelaporan progres berikutnya berhasil.
 * Kandidat mengirim laporan progres berikutnya (45% -> 70%) dan riwayat bertambah tanpa mengubah entri lama.
 *
 * Sinkronisasi dua arah slider <-> kolom angka adalah perilaku JavaScript di browser dan tidak tercakup
 * di sini; hanya hasil penyimpanan dan tampilan sisi server yang diverifikasi (lihat M4: "Rekomendasi pengujian Browser/Dusk").
 */
class TC_PBI29_002_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_002_laporan_progres_berikutnya_berhasil(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('Sebelumnya 45%');

        $response = $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 70,
                'note' => 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.',
            ]);

        $response->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');
        $this->assertDatabaseCount('progress_updates', 3);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('3 pembaruan')
            ->assertSee('Sebelumnya 70%')
            ->assertSeeInOrder(['Progres 70%', 'Progres 45%', 'Progres 20%']);
    }
}

