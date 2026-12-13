<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-020 (Dusk): Pengecekan integrasi dengan PBI terkait (regresi).
 * Progres terbaru terbaca oleh daftar kesepakatan UMKM (PBI-26/30) dan linimasa Penyerahan Hasil
 * (PBI-31); pelaporan tidak memblokir penyerahan hasil.
 */
class TC_PBI29_020_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_020_progres_terbaca_oleh_daftar_dan_penyerahan_hasil(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);
        $umkm = $this->umkmOf($agreement);
        $note = 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.';

        $this->browse(function (Browser $browser) use ($candidate, $umkm, $agreement, $note) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);
            $this->kirimProgres($browser, 70, $note)
                ->assertSee('Pembaruan progres berhasil dikirim.');

            // Linimasa Penyerahan Hasil (PBI-31) membaca progres terbaru; penyerahan hasil tetap tersedia.
            $browser->visit(route('kandidat.kesepakatan.penyerahan.index', $agreement))
                ->waitForText('Progres 70%')
                ->assertSee('Progres 70%')
                ->assertSee('Kirim Hasil Pekerjaan')
                ->screenshot('TC_PBI29_020_penyerahan_hasil');

            // Kartu daftar kesepakatan kandidat (PBI-26) menampilkan bar progres 70%.
            $browser->visit(route('kandidat.kesepakatan.index'))
                ->waitFor('@daftar-kesepakatan')
                ->assertSee('70%')
                ->screenshot('TC_PBI29_020_daftar_kandidat');

            // Kartu daftar kesepakatan UMKM (PBI-30) menampilkan bar progres 70% yang sama.
            $browser->loginAs($umkm)
                ->visit(route('umkm.kesepakatan.index'))
                ->waitFor('@daftar-kesepakatan')
                ->assertSee('70%')
                ->screenshot('TC_PBI29_020_daftar_umkm');
        });

        $this->assertDatabaseCount('progress_updates', 3);
    }
}
