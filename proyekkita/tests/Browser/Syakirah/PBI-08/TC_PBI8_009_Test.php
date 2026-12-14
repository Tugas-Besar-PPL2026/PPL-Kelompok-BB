<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_009_Test extends DuskTestCase
{
    public function test_tampilan_halaman_dan_menu_sidebar_admin(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.009@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', null, false, '1010101010101');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi')
                ->assertPathIs('/admin/verifikasi')
                ->assertSee('Verifikasi Akun UMKM')
                ->assertSee('Verifikasi UMKM');
        });
    }
}