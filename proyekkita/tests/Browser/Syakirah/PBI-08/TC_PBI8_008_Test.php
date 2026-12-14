<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_008_Test extends DuskTestCase
{
    public function test_kandidat_dan_umkm_membuka_antrean_verifikasi(): void
    {
        $kandidat = Pbi08TestHelper::makeUser('kandidat@proyekkita.test', 'Kandidat Uji', 'kandidat');
        $umkm = Pbi08TestHelper::makeUser('sweetcrumbs.008@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($umkm, 'Sweet Crumbs Bakery', 'pending', null, false, '9999999999999');

        $this->browse(function (Browser $browser) use ($kandidat, $umkm) {
            $browser->loginAs($kandidat)
                ->visit('/admin/verifikasi')
                ->assertSee('403');

            $browser->loginAs($umkm)
                ->visit('/admin/verifikasi')
                ->assertSee('403');
        });
    }
}