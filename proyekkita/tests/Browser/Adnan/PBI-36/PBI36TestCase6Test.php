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

    public function test_tc_pbi36_006a_guest_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit(sprintf(self::URL_HALAMAN, $this->data['agreement']))
                ->assertPathIs('/login');

            $this->assertContains($this->kirimPaksa($browser), [0, 401, 403]);
        });

        $this->assertPembayaran(self::STATUS_MENUNGGU, null);
    }

    public function test_tc_pbi36_006b_umkm_ditolak(): void
    {
        $this->cekAksesDitolak($this->data['umkm']);
    }

    public function test_tc_pbi36_006c_kandidat_lain_ditolak(): void
    {
        $this->cekAksesDitolak($this->data['kandidatLain']);
    }
}