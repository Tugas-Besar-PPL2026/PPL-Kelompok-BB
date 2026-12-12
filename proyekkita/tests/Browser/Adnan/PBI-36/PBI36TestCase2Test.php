<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase2Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_002_lapor_dengan_catatan_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->lapor($browser, self::CATATAN)
                ->waitForText(self::PESAN_SUKSES)
                ->assertPresent('@info-dilaporkan');
        });

        $this->assertPembayaran(self::STATUS_DILAPORKAN, self::CATATAN);
    }
}