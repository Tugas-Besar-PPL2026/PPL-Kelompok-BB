<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_001_Test extends DuskTestCase
{
    public function test_buka_antrean_menunggu(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin.verifikasi@proyekkita.test', 'Admin Verifikasi Test', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.001@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', null, false, '1234567890123');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi')
                ->assertPathIs('/admin/verifikasi')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Menunggu')
                ->assertSee('Setujui')
                ->assertSee('Tolak');
        });
    }
}