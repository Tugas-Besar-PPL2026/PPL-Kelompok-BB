<?php

namespace Tests\Browser\Adnan\PBI34;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase5Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_validasi_format_dan_ukuran_file_bukti_pembayaran(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC5ValidasiFile');
            $agreementId = $data['agreement_id'];

            $fileInvalidExt = $this->buatBerkasDummy('malware.exe', 50, 'MZ');
            $fileOversize = $this->buatBerkasDummy('bukti-besar.pdf', 5500, "%PDF-1.4\n");
            $today = $this->tanggalHariIniIso();

            $this->masukSebagaiUmkm($browser);

            // 1. Uji format file tidak diizinkan (.exe)
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);
            $termValue = $this->ambilNilaiTerminPertama($browser);

            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $termValue,
                paidAt: $today,
                referenceNumber: 'INV-EXE-01',
                proofFilePath: $fileInvalidExt
            );
            $this->lepaskanValidasiBawaanFormPembayaran($browser);

            $this->submitFormPembayaranTermin($browser)
                ->assertPathIs("/umkm/kesepakatan/{$agreementId}/pembayaran")
                ->assertDontSee('beserta bukti transfer berhasil dicatat.')
                ->assertSee('Belum Dibayar');

            // 2. Uji ukuran file melebihi batas maksimal (> 2 MB)
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);
            $termValue = $this->ambilNilaiTerminPertama($browser);

            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $termValue,
                paidAt: $today,
                referenceNumber: 'INV-BIG-02',
                proofFilePath: $fileOversize
            );
            $this->lepaskanValidasiBawaanFormPembayaran($browser);

            $this->submitFormPembayaranTermin($browser)
                ->assertPathIs("/umkm/kesepakatan/{$agreementId}/pembayaran")
                ->assertDontSee('beserta bukti transfer berhasil dicatat.')
                ->assertSee('Belum Dibayar');

            $this->keluar($browser);
        });
    }
}