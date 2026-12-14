<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_006_Test extends DuskTestCase
{
    public function test_menolak_umkm_dengan_alasan(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.006@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile($owner, 'Sweet Crumbs Bakery', 'pending', null, true, '7777777777777');
        $profileId = DB::table('umkm_profiles')->where('user_id', $owner->id)->value('id');

        $this->browse(function (Browser $browser) use ($admin, $profileId) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=pending&usaha=' . $profileId)
                ->assertSee('Sweet Crumbs Bakery')
                ->type('@alasan-penolakan', '  NIB tidak sesuai dengan nama usaha.  ')
                ->click('@btn-tolak')
                ->assertSee('Verifikasi UMKM ditolak.');
        });
    }
}