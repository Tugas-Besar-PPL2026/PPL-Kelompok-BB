<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_002_Test extends DuskTestCase
{
    public function test_jumlah_usaha_pada_tab_status(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');

        $u1 = Pbi08TestHelper::makeUser('sweetcrumbs.p1@proyekkita.test', 'Pemilik Sweet Crumbs 1', 'umkm');
        $u2 = Pbi08TestHelper::makeUser('sweetcrumbs.p2@proyekkita.test', 'Pemilik Sweet Crumbs 2', 'umkm');
        $u3 = Pbi08TestHelper::makeUser('sweetcrumbs.v1@proyekkita.test', 'Pemilik Sweet Crumbs 3', 'umkm');
        $u4 = Pbi08TestHelper::makeUser('sweetcrumbs.r1@proyekkita.test', 'Pemilik Sweet Crumbs 4', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($u1, 'Sweet Crumbs Bakery', 'pending', null, false, '1111111111111');
        Pbi08TestHelper::upsertUmkmProfile($u2, 'Sweet Crumbs Bakery Cabang 2', 'pending', null, false, '2222222222222');
        Pbi08TestHelper::upsertUmkmProfile($u3, 'Sweet Crumbs Bakery Cabang 3', 'verified', null, true, '3333333333333');
        Pbi08TestHelper::upsertUmkmProfile($u4, 'Sweet Crumbs Bakery Cabang 4', 'rejected', 'Data belum lengkap', false, '4444444444444');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi')
                ->assertSee('Menunggu')
                ->assertSee('Terverifikasi')
                ->assertSee('Ditolak');
        });
    }
}