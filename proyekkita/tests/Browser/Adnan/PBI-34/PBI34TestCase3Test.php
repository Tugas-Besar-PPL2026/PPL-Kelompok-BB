<?php

namespace Tests\Browser\Adnan\PBI34;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase3Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_pencatatan_pembayaran_tunai_tanpa_nomor_referensi(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC3Tunai');
            $agreementId = $data['agreement_id'];
            $fileBukti = $this->buatBerkasDummy('kwitansi-tunai.pdf', 150, "%PDF-1.4\n");

            $this->masukSebagaiUmkm($browser);
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);

            $termValue = $this->ambilNilaiTerminPertama($browser);
            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $termValue,
                paidAt: $this->tanggalHariIniIso(),
                referenceNumber: '',
                proofFilePath: $fileBukti
            );

            $this->submitFormPembayaranTermin($browser)
                ->waitForText('beserta bukti transfer berhasil dicatat.')
                ->assertDontSee('The reference number field is required');

            $this->keluar($browser);
        });
    }
}