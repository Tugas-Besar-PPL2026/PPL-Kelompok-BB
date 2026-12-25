<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase6Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_006_pembatasan_akses_dan_otorisasi_peran(): void
    {
        // 1. Guest -> diarahkan ke login
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(sprintf(self::URL_HALAMAN, $this->data['agreement']))
                ->assertPathIs('/login');

            $this->assertContains($this->kirimPaksa($browser), [0, 401, 403]);
        });

        $this->assertPembayaran(self::STATUS_MENUNGGU, null);

        // 2. UMKM -> ditolak
        $this->cekAksesDitolak($this->data['umkm']);

        // 3. Kandidat lain (bukan pihak kesepakatan) -> ditolak
        $this->cekAksesDitolak($this->data['kandidatLain']);
    }
}