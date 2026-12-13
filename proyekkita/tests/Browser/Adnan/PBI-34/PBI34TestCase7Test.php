<?php

namespace Tests\Browser\Adnan\PBI34;

use App\Models\Agreement;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase7Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_pembatasan_hak_akses_dan_integritas_kesepakatan(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Siapkan kesepakatan aktif & akun UMKM kedua lewat alur UI
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC7Akses');
            $agreementId = $data['agreement_id'];
            $url = "/umkm/kesepakatan/{$agreementId}/pembayaran";

            $kode = $this->kodeUnik();
            $umkmLain = [
                'email' => "dusk.umkm.lain.{$kode}@proyekkita.test",
                'sandi' => self::SANDI_E2E,
            ];
            $this->daftar($browser, 'umkm', 'UMKM Lain Dusk', $umkmLain['email'], $umkmLain['sandi']);
            // Diverifikasi agar penolakan bukan karena akun belum terverifikasi
            $this->siapkanUmkmTerverifikasi($browser, $umkmLain, "Dusk UMKM Lain {$kode}");

            $isian = [['reference_number', 'TRF-TIDAK-SAH']];

            // 2. Guest: GET dan POST diarahkan ke halaman login
            $this->keluar($browser);
            $browser->visit($url)->assertPathIs('/login');
            $this->kirimFormManipulasi($browser, 'POST', $url, $isian)
                ->assertPathIs('/login');
            $this->jedaLangkah();

            // 3. Kandidat ditolak (POST dikirim dari halaman yang punya token CSRF)
            $this->masukSebagaiKandidat($browser, $data['kandidat']);
            $this->kirimFormManipulasi($browser, 'POST', $url, $isian)
                ->assertSee('403');
            $browser->visit($url)->assertSee('403');
            $this->jedaLangkah();
            $this->keluar($browser);

            // 4. UMKM lain ditolak
            $this->masukSebagaiUmkm($browser, $umkmLain);
            $this->kirimFormManipulasi($browser, 'POST', $url, $isian)
                ->assertSee('403');
            $browser->visit($url)->assertSee('403');
            $this->jedaLangkah();
            $this->keluar($browser);

            // 5. Tidak ada data pembayaran yang berubah
            $this->assertSame(0, Agreement::findOrFail($agreementId)->payments()->count());
        });
    }
}