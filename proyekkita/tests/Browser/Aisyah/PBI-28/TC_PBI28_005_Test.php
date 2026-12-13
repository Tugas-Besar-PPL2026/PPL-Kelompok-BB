<?php

namespace Tests\Browser\Aisyah\PBI28;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-005 (Negatif) - Catatan 1000 karakter diterima, 1001 karakter ditolak.
 *
 * Precondition: kandidat yang sama terikat pada dua kesepakatan Aktif (A dan B), UMKM sudah mengajukan pembatalan
 *               pada keduanya.
 * Input       : Catatan A 1001 karakter 'a' (ditempel lewat script karena textarea ber-maxlength 1000);
 *               catatan B tepat 1000 karakter 'a'.
 * Expected    : A ditolak 'Catatan tanggapan maksimal 1000 karakter.'. B diterima; catatan tersimpan utuh.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-005')]
class TC_PBI28_005_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_005_batas_panjang_catatan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanDuaPengajuanKandidatSama($browser);
            $catatanA = str_repeat('a', 1001);
            $catatanB = str_repeat('a', 1000);

            $this->masuk($browser, $data['kandidat']);

            // Langkah 5: tolak pembatalan A dengan catatan 1001 karakter.
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $data['A']);
            $this->pilihTanggapan($browser, 'tolak');
            $this->isiCatatanTanggapan($browser, $catatanA, true);
            $this->kirimTanggapan($browser);
            $browser->waitFor('@galat-catatan', 10)
                ->assertSeeIn('@galat-catatan', 'Catatan tanggapan maksimal 1000 karakter.');
            $this->bukti($browser, 'TC_PBI28_005_A');

            $this->assertSame('pending', $this->pengajuan($data['A'])->last()->status->value, 'Pengajuan A tetap menunggu.');
            $this->assertSame('active', $this->statusKesepakatan($data['A']));

            // Langkah 6: tolak pembatalan B dengan catatan tepat 1000 karakter.
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $data['B']);
            $this->pilihTanggapan($browser, 'tolak');
            $this->isiCatatanTanggapan($browser, $catatanB, true);
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DITOLAK);
            $this->bukti($browser, 'TC_PBI28_005_B');

            $pengajuanB = $this->pengajuan($data['B'])->last();
            $this->assertSame('rejected', $pengajuanB->status->value);
            $this->assertSame($catatanB, $pengajuanB->response_note, 'Catatan B tersimpan utuh 1000 karakter.');
        });
    }
}
