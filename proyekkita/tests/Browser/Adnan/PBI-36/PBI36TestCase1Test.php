<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase1Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_001_melihat_termin_status_dan_bukti(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaHalaman($browser)
                ->assertSee('Termin 1')
                ->assertSee('1.250.000')
                ->assertSee(self::REFERENSI)
                ->assertPresent('@lihat-bukti')
                ->assertPresent('@unduh-bukti')
                ->assertPresent('@tombol-konfirmasi')
                ->assertVisible('@tombol-laporkan');
        });
    }
}