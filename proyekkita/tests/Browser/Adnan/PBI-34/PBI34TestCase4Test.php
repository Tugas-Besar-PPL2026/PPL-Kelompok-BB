<?php

namespace Tests\Browser\Adnan\PBI34;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase4Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_validasi_field_wajib_kosong_saat_mencatat_pembayaran(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC4ValidasiKosong');
            $agreementId = $data['agreement_id'];

            $this->masukSebagaiUmkm($browser);
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);

            $termValue = $this->ambilNilaiTerminPertama($browser);
            if ($termValue !== '') {
                $browser->select('payment_term_id', $termValue);
                $this->jedaLangkah();
            }

            // Kosongkan tanggal transfer dan lepaskan atribut required bawaan HTML agar validasi server teruji
            $browser->driver->executeScript(
                "const el = document.getElementById('paid_at'); if (el) { el.value = ''; el.dispatchEvent(new Event('change', { bubbles: true })); }"
            );
            $this->jedaLangkah();
            $this->lepaskanValidasiBawaanFormPembayaran($browser);

            $this->submitFormPembayaranTermin($browser)
                ->assertPathIs("/umkm/kesepakatan/{$agreementId}/pembayaran")
                ->assertDontSee('beserta bukti transfer berhasil dicatat.')
                ->assertSee('Tanggal transfer wajib diisi.')
                ->assertSee('Bukti transfer wajib diunggah.')
                ->assertSee('Belum Dibayar');

            $this->keluar($browser);
        });
    }
}