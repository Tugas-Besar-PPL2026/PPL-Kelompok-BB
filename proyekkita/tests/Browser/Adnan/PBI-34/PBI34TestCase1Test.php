<?php

namespace Tests\Browser\Adnan\PBI34;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PembayaranTerminE2E;
use Tests\DuskTestCase;

class PBI34TestCase1Test extends DuskTestCase
{
    use PembayaranTerminE2E;

    public function test_tampilan_halaman_dan_skema_termin_pembayaran_umkm(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Siapkan proyek & kesepakatan aktif lewat alur UI
            $data = $this->siapkanKesepakatanAktifLewatUi($browser, 'TC1Termin');
            $agreementId = $data['agreement_id'];

            // 2. Login sebagai UMKM lalu buka halaman pembayaran termin
            $this->masukSebagaiUmkm($browser);
            $this->bukaHalamanPembayaranTermin($browser, $agreementId)
                ->assertSee($data['judul'])
                ->assertSee('Daftar Termin & Status Pembayaran')
                ->assertSee('Catat Pembayaran Termin')
                ->assertSee('Belum Dibayar');

            $this->keluar($browser);
        });
    }
}