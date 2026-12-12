<?php

namespace Tests\Browser\Aisyah\PBI27;

use App\Models\Agreement;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-015 (Negatif) - UMKM atau kandidat yang bukan pihak kesepakatan, atau ID kesepakatan tidak ada.
 *
 * ID 9999 dipakai sesuai test case. Karena database dusk menyimpan data antar-eksekusi, bila ID 9999 kebetulan
 * sudah ada, dipakai ID lain yang dijamin belum ada (ID terbesar + 9999).
 * Expected : Respons 404 untuk ketiga kondisi. Tidak ada pengajuan tersimpan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-015')]
class TC_PBI27_015_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_015_bukan_pihak_atau_tidak_ada_404(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $umkmLain = $this->daftarUmkm($browser, 'UMKM Lain');
            $kandidatLain = $this->daftarKandidat($browser, 'K Lain');
            $tidakAda = Agreement::query()->whereKey(9999)->exists() ? (int) Agreement::query()->max('id') + 9999 : 9999;

            // Langkah 1: UMKM lain membuka detail lalu mengirim POST.
            $this->masuk($browser, $umkmLain);
            $browser->visit("/umkm/kesepakatan/{$id}")->assertDontSee($data['proyek']['judul']);
            $browser->visit('/umkm/profil');
            $this->kirimPostLewatBrowser($browser, "/umkm/kesepakatan/{$id}/pembatalan", ['alasan_pembatalan' => self::ALASAN_UMKM]);
            $browser->assertSee('404');
            $this->bukti($browser, 'TC_PBI27_015_umkm_lain');

            // Langkah 2: kandidat lain mengulangi langkah 1.
            $this->masuk($browser, $kandidatLain);
            $browser->visit("/kandidat/kesepakatan/{$id}")->assertDontSee($data['proyek']['judul']);
            $browser->visit('/kandidat/profil');
            $this->kirimPostLewatBrowser($browser, "/kandidat/kesepakatan/{$id}/pembatalan", ['alasan_pembatalan' => self::ALASAN_KANDIDAT]);
            $browser->assertSee('404');
            $this->bukti($browser, 'TC_PBI27_015_kandidat_lain');

            // Langkah 3: UMKM pihak kesepakatan mengirim POST ke ID yang tidak ada.
            $this->masuk($browser, $data['umkm']);
            $this->kirimPostLewatBrowser($browser, "/umkm/kesepakatan/{$tidakAda}/pembatalan", ['alasan_pembatalan' => self::ALASAN_UMKM]);
            $browser->assertSee('404');
            $this->bukti($browser, 'TC_PBI27_015_tidak_ada');

            $this->assertCount(0, $this->pengajuan($id), 'Tidak ada pengajuan tersimpan untuk kesepakatan uji.');
            $this->assertCount(0, $this->pengajuan($tidakAda));
        });
    }
}
