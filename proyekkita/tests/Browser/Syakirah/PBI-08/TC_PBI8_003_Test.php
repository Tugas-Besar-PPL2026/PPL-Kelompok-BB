<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_003_Test extends DuskTestCase
{
    public function test_filter_antrean_per_status(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.003@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', null, false, '3030303030303');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi')
                ->clickLink('Terverifikasi')
                ->assertSee('Terverifikasi')
                ->clickLink('Ditolak')
                ->assertSee('Ditolak')
                ->clickLink('Menunggu')
                ->assertSee('Menunggu');
        });
    }
}