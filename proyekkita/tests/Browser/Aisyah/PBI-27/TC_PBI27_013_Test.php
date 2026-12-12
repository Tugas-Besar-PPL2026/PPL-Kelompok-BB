<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-013 (Negatif) - Admin tidak boleh mengajukan pembatalan.
 *
 * Expected : Respons 403 untuk halaman detail dan untuk kedua pengiriman
 *            (/umkm/kesepakatan/{id}/pembatalan dan /kandidat/kesepakatan/{id}/pembatalan). Tidak ada pengajuan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-013')]
class TC_PBI27_013_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_013_admin_mendapat_403(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1-4: login Admin.
            $this->masuk($browser, $this->akunAdmin());

            // Langkah 5: buka URL detail kesepakatan UMKM.
            $browser->visit("/umkm/kesepakatan/{$id}")
                ->assertSee('403')
                ->assertDontSee($data['proyek']['judul']);
            $this->bukti($browser, 'TC_PBI27_013_detail');

            // Langkah 6: (uji HTTP) POST dari sesi Admin ke kedua route pengajuan.
            foreach (["/umkm/kesepakatan/{$id}/pembatalan", "/kandidat/kesepakatan/{$id}/pembatalan"] as $url) {
                $browser->visit('/admin/data-master');
                $this->kirimPostLewatBrowser($browser, $url, ['alasan_pembatalan' => self::ALASAN_UMKM]);
                $browser->assertSee('403');
            }
            $this->bukti($browser, 'TC_PBI27_013_post');

            $this->assertCount(0, $this->pengajuan($id), 'Tidak ada pengajuan tersimpan.');
        });
    }
}
