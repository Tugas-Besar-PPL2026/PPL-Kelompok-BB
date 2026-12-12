<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase4Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_004a_catatan_tepat_batas_diterima(): void
    {
        $catatan = str_repeat('a', self::MAKS_CATATAN);

        $this->browse(function (Browser $browser) use ($catatan) {
            $this->lapor($browser, $catatan)->waitForText(self::PESAN_SUKSES);
        });

        $this->assertPembayaran(self::STATUS_DILAPORKAN, $catatan);
    }

    public function test_tc_pbi36_004b_catatan_melebihi_batas_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->lapor($browser, str_repeat('a', self::MAKS_CATATAN + 1))
                ->waitFor('@error-catatan')
                ->assertDontSee(self::PESAN_SUKSES);
        });

        $this->assertPembayaran(self::STATUS_MENUNGGU, null);
    }
}