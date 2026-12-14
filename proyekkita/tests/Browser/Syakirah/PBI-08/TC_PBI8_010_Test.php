<?php

namespace Tests\Browser\PBI08;

require_once __DIR__ . '/Pbi08TestHelper.php';

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC_PBI8_010_Test extends DuskTestCase
{
    public function test_alur_utuh_pbi1_pbi8_pbi1(): void
    {
        $admin = Pbi08TestHelper::makeUser('admin@proyekkita.test', 'Admin Utama', 'admin');
        $owner = Pbi08TestHelper::makeUser('sweetcrumbs.010@proyekkita.test', 'Pemilik Sweet Crumbs Bakery', 'umkm');

        DB::table('umkm_profiles')->where('user_id', $owner->id)->delete();

        $this->browse(function (Browser $browser) use ($admin, $owner) {
            // 1. UMKM mengisi profil lalu simpan -> Menunggu
            $browser->loginAs($owner)
                ->visit('/umkm/profil')
                ->type('@nama-usaha', 'Sweet Crumbs Bakery')
                ->type('@bidang-usaha', 'Kuliner & Minuman')
                ->keys('@bidang-usaha', '{escape}')
                ->type('@deskripsi-usaha', 'Bakery rumahan untuk uji alur Sweet Crumbs Bakery.')
                ->type('@kontak-usaha', '081234567890')
                ->type('@kota-usaha', 'Bandung')
                ->type('@alamat-usaha', 'Jl. Telekomunikasi No. 1')
                ->type('@nib', '1234567890123')
                ->click('@simpan-profil')
                ->waitFor('@status-verifikasi')
                ->assertSeeIn('@status-verifikasi', 'Menunggu');

            $profileId = DB::table('umkm_profiles')->where('user_id', $owner->id)->value('id');

            // 2. Admin menyetujui
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=pending&usaha=' . $profileId)
                ->waitFor('@btn-setujui')
                ->click('@btn-setujui')
                ->pause(400);

            // 3. UMKM mengubah kontak -> tetap Terverifikasi
            $browser->loginAs($owner)
                ->visit('/umkm/profil')
                ->assertSeeIn('@status-verifikasi', 'Terverifikasi')
                ->type('@kontak-usaha', '081299998888')
                ->click('@simpan-profil')
                ->waitFor('@status-verifikasi')
                ->assertSeeIn('@status-verifikasi', 'Terverifikasi');

            // 4. UMKM mengubah nama usaha -> kembali Menunggu
            $browser->type('@nama-usaha', 'Sweet Crumbs Bakery Baru')
                ->click('@simpan-profil')
                ->waitFor('@status-verifikasi')
                ->assertSeeIn('@status-verifikasi', 'Menunggu');

            // 5. Admin menolak dengan alasan -> Ditolak
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi?status=pending&usaha=' . $profileId)
                ->waitFor('@alasan-penolakan')
                ->type('@alasan-penolakan', 'Nama usaha perlu disesuaikan dengan dokumen.')
                ->click('@btn-tolak')
                ->pause(400);

            // 6. UMKM memperbaiki profil -> kembali Menunggu
            $browser->loginAs($owner)
                ->visit('/umkm/profil')
                ->assertSeeIn('@status-verifikasi', 'Ditolak')
                ->type('@nama-usaha', 'Sweet Crumbs Bakery')
                ->click('@simpan-profil')
                ->waitFor('@status-verifikasi')
                ->assertSeeIn('@status-verifikasi', 'Menunggu');
        });
    }
}