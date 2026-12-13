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

    public function test_tc_pbi36_005a_tidak_bisa_lapor_ulang_setelah_dilaporkan(): void
    {
        $this->cekLaporUlangDitolak(self::STATUS_DILAPORKAN, 'Laporan pertama');
    }

    public function test_tc_pbi36_005b_tidak_bisa_lapor_setelah_dikonfirmasi(): void
    {
        $this->cekLaporUlangDitolak(self::STATUS_DIKONFIRMASI, null);
    }
}