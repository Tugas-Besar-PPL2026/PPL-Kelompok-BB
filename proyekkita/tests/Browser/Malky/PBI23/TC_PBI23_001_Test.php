<?php

namespace Tests\Browser\Malky\PBI23;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\TutupProyekDuskTestCase;

/**
 * TC-PBI23-001 | Read - Buka modal Tutup Proyek | Positif
 * Tombol Tutup Proyek hanya di kartu Dipublikasikan dan membuka modal tanpa mengubah data
 */
class TC_PBI23_001_Test extends TutupProyekDuskTestCase
{
    public function test_tc_pbi23_001_tombol_tutup_proyek_hanya_di_kartu_dipublikasikan_dan_membuka_modal(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $terbit = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($terbit);
        $draf = $this->buatProyekAwal($umkm, [
            'title' => 'Foto Produk Katalog Kopi Gayo',
            'category_id' => $this->kategori('Fotografi Produk')->id,
            'description' => 'Memotret 3 varian biji kopi Gayo untuk katalog produk digital Kopi Nusantara.',
        ]);
        $menunggu = $this->buatProyekAwal($umkm, [
            'title' => 'Konten Instagram Kopi Liberika',
            'category_id' => $this->kategori('Pemasaran Digital')->id,
            'description' => 'Membuat 9 konten unggahan Instagram untuk memperkenalkan kopi Liberika Riau.',
            'status' => ProjectStatus::PendingReview,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $terbit, $draf, $menunggu) {
            // Langkah 2: periksa tombol di setiap kartu
            $this->bukaProyekSaya($this->masuk($browser, $umkm))
                ->assertSeeIn('@tutup-proyek-' . $terbit->id, 'Tutup Proyek')
                ->assertMissing('@tutup-proyek-' . $draf->id)
                ->assertDontSeeIn('@kartu-proyek-' . $draf->id, 'Tutup Proyek')
                ->assertMissing('@tutup-proyek-' . $menunggu->id)
                ->assertDontSeeIn('@kartu-proyek-' . $menunggu->id, 'Tutup Proyek');

            // Langkah 3: klik Tutup Proyek pada kartu Dipublikasikan
            $this->bukaModalTutup($browser, $terbit)
                ->assertSeeIn('@status-proyek-' . $terbit->id, 'Dipublikasikan');
        });

        $this->assertSame(ProjectStatus::Published, $terbit->refresh()->status);
    }
}
