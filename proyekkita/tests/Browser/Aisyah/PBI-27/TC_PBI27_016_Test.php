<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-016 (Negatif) - Alasan berisi HTML/script ditampilkan sebagai teks.
 *
 * Input    : "<script>alert(1)</script>" + 20 karakter 'x'.
 * Expected : Pengajuan tersimpan. Alasan tampil sebagai teks apa adanya bagi kedua pihak; script tidak
 *            dijalankan dan tidak ada dialog alert.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-016')]
class TC_PBI27_016_Test extends PembatalanDuskTestCase
{
    private const ALASAN_SCRIPT = '<script>alert(1)</script>xxxxxxxxxxxxxxxxxxxx';

    public function test_TC_PBI27_016_alasan_html_ditampilkan_sebagai_teks(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];

            // Langkah 1-6: UMKM mengajukan pembatalan dengan alasan berisi script.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_SCRIPT);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');

            // Langkah 7a: muat ulang detail sebagai UMKM.
            $this->bukaDetailLewatUrl($browser, 'umkm', $id);
            $this->periksaAlasanSebagaiTeks($browser);
            $this->bukti($browser, 'TC_PBI27_016_umkm');

            // Langkah 7b: login sebagai kandidat dan buka detail yang sama.
            $this->masuk($browser, $data['kandidat']);
            $this->bukaDetailLewatMenu($browser, 'kandidat', $id);
            $this->periksaAlasanSebagaiTeks($browser);
            $this->bukti($browser, 'TC_PBI27_016_kandidat');

            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan, 'Pengajuan tersimpan.');
            $this->assertSame(self::ALASAN_SCRIPT, $pengajuan[0]->reason, 'Alasan tersimpan apa adanya.');
        });
    }

    private function periksaAlasanSebagaiTeks(Browser $browser): void
    {
        $this->assertTidakAdaDialogAlert($browser);
        $browser->assertSeeIn('@alasan-pengajuan-pembatalan', self::ALASAN_SCRIPT);

        $adaElemenScript = $browser->script("return document.querySelector('[dusk=\"alasan-pengajuan-pembatalan\"] script') !== null;")[0];
        $this->assertFalse($adaElemenScript, 'Alasan tidak boleh dirender sebagai elemen <script>.');
    }
}
