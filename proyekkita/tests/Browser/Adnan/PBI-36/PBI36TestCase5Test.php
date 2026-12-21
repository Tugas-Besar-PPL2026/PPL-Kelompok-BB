<?php

namespace Tests\Browser\PBI36;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Browser\Concerns\PBI36Helper;
use Tests\DuskTestCase;

class PBI36TestCase5Test extends DuskTestCase
{
    use DatabaseMigrations, PBI36Helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->data = $this->siapkanData();
    }

    public function test_tc_pbi36_005_tolak_pelaporan_berulang(): void
    {
        // Sudah dilaporkan -> tidak bisa lapor ulang
        $this->cekLaporUlangDitolak(self::STATUS_DILAPORKAN, 'Laporan pertama');

        // Sudah dikonfirmasi -> tidak bisa dilaporkan
        $this->cekLaporUlangDitolak(self::STATUS_DIKONFIRMASI, null);
    }
}