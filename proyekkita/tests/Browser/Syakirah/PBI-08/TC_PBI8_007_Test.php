<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_007_Test extends DuskTestCase
{
    public function test_menolak_tanpa_alasan(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.007@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', null, false, '8888888888888');
        $profileId = DB::table('umkm_profiles')->where('user_id', $owner->id)->value('id');

        $this->browse(function (Browser $browser) use ($admin, $profileId) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=pending&usaha=' . $profileId)
                ->assertSee('Sweet Crumbs Bakery')
                ->click('@btn-tolak')
                ->waitFor('@galat-alasan')
                ->assertPresent('@galat-alasan')
                ->assertSee('Menunggu');
        });
    }
}