<?php

namespace Tests\Browser\Malky\PBI22;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-011 | Exception - Tombol per status | Negatif
 * Tombol Ubah Proyek hanya tampil di kartu Dipublikasikan
 */
class TC_PBI22_011_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_011_tombol_ubah_proyek_hanya_di_kartu_dipublikasikan(): void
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
            $this->bukaProyekSaya($this->masuk($browser, $umkm))
                ->assertSeeIn('@status-proyek-' . $terbit->id, 'Dipublikasikan')
                ->assertSeeIn('@ubah-proyek-' . $terbit->id, 'Ubah Proyek')
                ->assertSeeIn('@status-proyek-' . $draf->id, 'Draf')
                ->assertPresent('@lanjutkan-draf-' . $draf->id)
                ->assertMissing('@ubah-proyek-' . $draf->id)
                ->assertDontSeeIn('@kartu-proyek-' . $draf->id, 'Ubah Proyek')
                ->assertSeeIn('@status-proyek-' . $menunggu->id, 'Menunggu Moderasi')
                ->assertMissing('@ubah-proyek-' . $menunggu->id)
                ->assertDontSeeIn('@kartu-proyek-' . $menunggu->id, 'Ubah Proyek');
        });
    }
}
