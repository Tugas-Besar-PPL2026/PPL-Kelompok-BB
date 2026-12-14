<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_005_Test extends DuskTestCase
{
    public function test_menyetujui_umkm(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.005@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', 'Alasan lama', false, '6666666666666');
        $profileId = DB::table('umkm_profiles')->where('user_id', $owner->id)->value('id');

        $this->browse(function (Browser $browser) use ($admin, $owner, $profileId) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=pending&usaha=' . $profileId)
                ->assertSee('Sweet Crumbs Bakery')
                ->waitFor('@btn-setujui')
                ->click('@btn-setujui')
                ->pause(400)
                ->assertPathIs('/admin/verifikasi');

            $browser->loginAs($owner)
                ->visit('/umkm/profil')
                ->assertSeeIn('@status-verifikasi', 'Terverifikasi');
        });
    }
}