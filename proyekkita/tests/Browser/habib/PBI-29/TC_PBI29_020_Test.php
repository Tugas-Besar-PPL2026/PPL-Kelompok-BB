<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-020: Pengecekan integrasi dengan PBI terkait (regresi).
 * Progres terbaru terbaca oleh daftar kesepakatan UMKM (PBI-26/30) dan linimasa Penyerahan Hasil (PBI-31);
 * pelaporan tidak memblokir penyerahan hasil. Semua bagian ini memakai ulang Agreement::progressUpdates()
 * dan AgreementPresenter::latestProgress() yang sudah ada sebelum PBI-29, sehingga tidak ada kode
 * tambahan yang perlu dibuat untuk memenuhi ini.
 */
class TC_PBI29_020_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_020_progres_terbaca_oleh_daftar_dan_penyerahan_hasil(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 70,
                'note' => 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        // Linimasa Penyerahan Hasil (PBI-31) membaca progres terbaru; penyerahan hasil tetap tersedia.
        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.penyerahan.index', $agreement))
            ->assertOk()
            ->assertSee('Progres 70%')
            ->assertSee('Kirim Hasil Pekerjaan');

        // Kartu daftar kesepakatan kandidat (PBI-26) menampilkan bar progres 70%.
        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.index'))
            ->assertOk()
            ->assertSee('70%');

        // Kartu daftar kesepakatan UMKM (PBI-30) menampilkan bar progres 70% yang sama.
        $this->actingAs($this->umkmOf($agreement))
            ->get(route('umkm.kesepakatan.index'))
            ->assertOk()
            ->assertSee('70%');

        $this->assertDatabaseCount('progress_updates', 3);
    }
}

