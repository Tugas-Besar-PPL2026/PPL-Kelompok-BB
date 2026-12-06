<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-006 | Exception - UMKM belum terverifikasi | Negatif
 * UMKM yang verifikasinya masih menunggu membuka halaman Tinjau
 */
class TC_PBI11_006_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_006_umkm_belum_terverifikasi_tidak_bisa_mengajukan(): void
    {
        $andi = $this->buatUmkmRotiAndiBelumTerverifikasi();
        $project = $this->buatProyekAwal($andi, [
            'title' => 'Desain Kemasan Roti Manis Roti Andi',
            'description' => 'Roti Andi membutuhkan desainer untuk membuat kemasan roti manis yang menarik untuk dijual di toko dan marketplace.',
            'expected_output' => "Desain kemasan roti manis siap cetak (PDF dan AI)\nMockup kemasan untuk foto produk",
        ]);

        $this->browse(function (Browser $browser) use ($andi, $project) {
            $this->bukaHalamanTinjau($this->masuk($browser, $andi), $project)
                ->assertPresent('[dusk="syarat-verified"].no')
                ->assertSeeIn('@syarat-verified', 'Akun UMKM sudah terverifikasi')
                ->assertSeeIn('@syarat-verified', 'Menunggu verifikasi admin')
                ->assertDisabled('@pernyataan')
                ->assertButtonDisabled('@ajukan-moderasi')
                ->assertSee('Lengkapi syarat yang belum terpenuhi');
        });

        $this->assertSame(ProjectStatus::Draft, $project->refresh()->status);
    }
}
