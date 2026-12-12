<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-015: Pengecekan isi dan urutan Riwayat Progres.
 * Riwayat Progres menampilkan entri terbaru di atas lengkap dengan persentase, waktu (WIB),
 * catatan, dan jumlah pembaruan; bertambah setelah laporan baru dan tetap benar setelah muat ulang.
 */
class TC_PBI29_015_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_015_riwayat_progres_terurut_terbaru_di_atas(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('2 pembaruan')
            ->assertSeeInOrder(['Progres 45%', 'Progres 20%'])
            ->assertSee('Revisi palet warna label sesuai arahan. Mockup kemasan Arabika Gayo dan Robusta Temanggung selesai.')
            ->assertSee('Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.');

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 60, 'note' => 'Katalog halaman 6-8 dalam pengerjaan.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('3 pembaruan')
            ->assertSeeInOrder(['Progres 60%', 'Progres 45%', 'Progres 20%']);
    }
}

