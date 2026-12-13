<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-009 (Dusk): Pengecekan penanganan teks catatan (trimming dan keamanan tampilan).
 * Catatan dengan spasi tepi, tag HTML/script, tanda markdown, dan emoji disimpan sebagai teks
 * dan ditampilkan apa adanya (Blade meng-escape keluaran).
 *
 * Catatan diisi lewat skrip (bukan diketik huruf demi huruf) agar karakter tag dan emoji tidak
 * disalahartikan sebagai tombol khusus oleh driver; pengiriman tetap lewat klik tombol sungguhan.
 */
class TC_PBI29_009_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_009_catatan_di_trim_dan_di_escape(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $candidate = $this->candidateOf($agreement);
        $raw = "  <script>alert('x')</script> Revisi **warna** & 🙂 selesai.  ";
        $expected = "<script>alert('x')</script> Revisi **warna** & 🙂 selesai.";

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $raw, $expected) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);

            $browser->type('@input-persentase', '55');
            $this->isiCatatanLewatSkrip($browser, $raw);
            $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-progres'), 20)
                ->assertSee('Pembaruan progres berhasil dikirim.')
                ->assertSeeIn('@riwayat-progres', $expected)
                ->screenshot('TC_PBI29_009_trim_dan_escape');

            // Blade meng-escape catatan (BR-29-12): teks tampil apa adanya, tapi tag <script> tidak
            // pernah jadi elemen <script> sungguhan di DOM (tidak dieksekusi).
            $tampilSebagaiTeksMentah = $browser->driver->executeScript(
                "return document.querySelector('[dusk=\"riwayat-progres\"]').innerHTML.includes('&lt;script&gt;');"
            );
            $this->assertTrue($tampilSebagaiTeksMentah);

            $adaElemenScriptAsing = $browser->driver->executeScript(
                "return [...document.querySelectorAll('[dusk=\"riwayat-progres\"] script')].some(el => el.textContent.includes('alert'));"
            );
            $this->assertFalse($adaElemenScriptAsing);
        });

        $this->assertDatabaseHas('progress_updates', ['percentage' => 55, 'note' => $expected]);
    }
}
