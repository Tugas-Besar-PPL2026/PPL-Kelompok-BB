<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_004_Test extends DuskTestCase
{
    public function test_tab_ditolak_menampilkan_alasan_tanpa_form_keputusan(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.004@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        Pbi08TestHelper::upsertUmkmProfile(
            $owner,
            'Sweet Crumbs Bakery',
            'rejected',
            'NIB tidak sesuai dengan nama usaha.',
            false,
            '5555555555555'
        );

        $profileId = DB::table('umkm_profiles')->where('user_id', $owner->id)->value('id');

        $this->browse(function (Browser $browser) use ($admin, $profileId) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=rejected&usaha=' . $profileId)
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Ditolak')
                ->assertSee('NIB tidak sesuai dengan nama usaha.')
                ->assertDontSee('Setujui');
        });
    }
}