<?php

namespace Tests\Browser\Adnan\PBI34;

use App\Models\Agreement;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase6Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_batas_panjang_karakter_nomor_referensi(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC6Ref100');
            $agreementId = $data['agreement_id'];

            // PNG asli 1x1 piksel agar lolos pengecekan tipe file
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            $file1 = $this->buatBerkasDummy('bukti-100.png', 100, $png);
            $file2 = $this->buatBerkasDummy('bukti-101.png', 100, $png);

            $ref100 = str_repeat('A', 100);
            $ref101 = str_repeat('B', 101);
            $today = $this->tanggalHariIniIso();

            $this->masukSebagaiUmkm($browser);

            // 1. 101 karakter harus ditolak validasi server
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);
            $termValue = $this->ambilNilaiTerminPertama($browser);

            // Lepas maxlength agar 101 karakter tidak terpotong di browser
            $browser->script("document.querySelector('[name=\"reference_number\"]').removeAttribute('maxlength');");

            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $termValue,
                paidAt: $today,
                referenceNumber: $ref101,
                proofFilePath: $file2
            );

            $this->submitFormPembayaranTermin($browser)
                ->waitForText('Nomor referensi maksimal 100 karakter.')
                ->assertPathIs("/umkm/kesepakatan/{$agreementId}/pembayaran");

            $this->assertSame(0, Agreement::findOrFail($agreementId)->payments()->count());

            // 2. 100 karakter (batas maksimal) harus berhasil
            $this->bukaHalamanPembayaranTermin($browser, $agreementId);
            $termValue = $this->ambilNilaiTerminPertama($browser);

            $this->isiFormPembayaranTermin(
                browser: $browser,
                termValue: $termValue,
                paidAt: $today,
                referenceNumber: $ref100,
                proofFilePath: $file1
            );

            $this->submitFormPembayaranTermin($browser)
                ->waitForText('beserta bukti transfer berhasil dicatat.')
                ->assertSee($ref100);

            $this->assertSame(1, Agreement::findOrFail($agreementId)->payments()->count());

            $this->keluar($browser);
        });
    }
}