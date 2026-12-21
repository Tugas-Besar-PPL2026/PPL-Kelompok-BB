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

    public function test_tc_pbi36_004_batas_panjang_catatan(): void
    {
        $tepatBatas = str_repeat('a', self::MAKS_CATATAN);

        $this->browse(function (Browser $browser) use ($tepatBatas) {
            // Langkah 1: catatan melebihi batas (MAKS + 1) -> ditolak
            $this->lapor($browser, str_repeat('a', self::MAKS_CATATAN + 1))
                ->waitFor('@error-catatan')
                ->assertDontSee(self::PESAN_SUKSES);

            $this->assertPembayaran(self::STATUS_MENUNGGU, null);

            // Langkah 2: catatan tepat di batas (MAKS) -> diterima
            $this->lapor($browser, $tepatBatas)->waitForText(self::PESAN_SUKSES);
        });

        $this->assertPembayaran(self::STATUS_DILAPORKAN, $tepatBatas);
    }
}