<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase3Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_003_catatan_kosong_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->lapor($browser, '')
                ->waitFor('@error-catatan')
                ->assertDontSee(self::PESAN_SUKSES);
        });

        $this->assertPembayaran(self::STATUS_MENUNGGU, null);
    }
}