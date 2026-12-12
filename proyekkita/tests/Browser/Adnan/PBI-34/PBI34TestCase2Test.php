<?php

namespace Tests\Browser\Adnan\PBI34;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase2Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_mencatat_pembayaran_termin_valid_beserta_bukti_transfer(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC2Termin');
            $agreementId = $data['agreement_id'];
            $buktiPath = $this->buatBerkasDummy('bukti-termin-1.jpg', 120, "\xFF\xD8\xFF\xE0");

            $this->masukSebagaiUmkm($browser);
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);

            // Pilih termin pertama yang tersedia di dropdown setelah opsi placeholder
            $firstTermValue = $this->ambilNilaiTerminPertama($browser);

            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $firstTermValue,
                paidAt: $this->tanggalHariIniIso(),
                referenceNumber: 'TRF-BCA-982716',
                proofFilePath: $buktiPath
            );

            $this->submitFormPembayaranTermin($browser)
                ->waitForText('beserta bukti transfer berhasil dicatat.')
                ->assertSee('TRF-BCA-982716')
                ->assertSee('Lihat Bukti');

            $this->keluar($browser);
        });
    }
}