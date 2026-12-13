<?php

namespace Tests\Browser\habib\PBI30;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-008 (Dusk): Pengecekan halaman bersifat baca saja.
 * UMKM tidak dapat menambah, mengubah, atau menghapus laporan progres: tidak ada form/tombol
 * di layar, dan method POST/PUT/DELETE pada URL halaman ditolak.
 * [Acceptance Criteria] AC-30.4 (BR-30-03).
 *
 * Catatan: excel memakai URL contoh "/umkm/kesepakatan/{id}/progres"; aplikasi tidak punya
 * halaman progres terpisah untuk UMKM (riwayat tampil di halaman detail kesepakatan yang sama,
 * route umkm.kesepakatan.show, hanya method GET yang terdaftar) -- dipakai sesuai catatan excel
 * "(sesuaikan dengan URL aplikasi)". Pemeriksaan method POST/PUT/DELETE adalah pemeriksaan
 * protokol HTTP, bukan sesuatu yang bisa diklik dari UI, sehingga tetap dikirim lewat klien HTTP
 * test (bukan Chrome) pada bagian ini; bagian "tidak ada form/tombol" diperiksa di Chrome sungguhan.
 */
class TC_PBI30_008_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_008_halaman_umkm_baca_saja(): void
    {
        $agreement = $this->makeAgreementWithThreeReports();
        $umkm = $this->umkmOf($agreement);
        $url = route('umkm.kesepakatan.show', $agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement)
                ->assertMissing('@form-progres')
                ->assertMissing('@kirim-progres')
                ->screenshot('TC_PBI30_008_baca_saja');
        });

        $this->actingAs($umkm)->post($url)->assertStatus(405);
        $this->actingAs($umkm)->put($url)->assertStatus(405);
        $this->actingAs($umkm)->delete($url)->assertStatus(405);

        $this->assertDatabaseCount('progress_updates', 3);
    }
}
