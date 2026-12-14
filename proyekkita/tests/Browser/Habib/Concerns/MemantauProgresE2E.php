<?php

namespace Tests\Browser\habib\Concerns;

use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;

/**
 * Helper Dusk (browser sungguhan) untuk TC-PBI30-001 s.d. 010 (Test_Case_ProyekKita_PBI30.xlsx):
 * UMKM memantau Riwayat Progres Pekerjaan pada halaman Kesepakatan & Progres.
 *
 * Data precondition (akun, kesepakatan, laporan progres) disiapkan lewat factory/model, sama seperti
 * TC-PBI29-xxx (BuildsProgressTestData) -- bukan lewat UI -- karena alur Susun/Setujui Kesepakatan
 * (PBI-24/25/26) dan Laporkan Progres (PBI-29) sudah punya test sendiri. Yang diuji Dusk di sini
 * khusus langkah PBI-30: login sampai membuka detail kesepakatan lewat menu & tab sungguhan di
 * Chrome, lalu memeriksa apa yang benar-benar tampil di layar (bukan hanya isi respons HTTP).
 */
trait MemantauProgresE2E
{
    use BuildsMonitoringTestData;

    /** Login sebagai UMKM, klik menu "Kesepakatan & Progres", klik tab, lalu klik "Buka" pada baris kesepakatan. */
    protected function bukaDetailUmkmViaMenu(Browser $browser, User $umkm, Agreement $agreement, string $tab = 'active'): Browser
    {
        $jeda = (int) env('DUSK_JEDA', 0);

        $browser->loginAs($umkm)
            ->visit(route('umkm.profil.edit'))
            ->pause($jeda)
            ->clickLink('Kesepakatan & Progres')
            ->waitFor('@daftar-kesepakatan')
            ->click("@tab-{$tab}")
            ->waitFor("@buka-kesepakatan-{$agreement->id}")
            ->pause($jeda)
            ->click("@buka-kesepakatan-{$agreement->id}")
            ->waitFor('@detail-kesepakatan')
            ->pause($jeda);

        return $browser;
    }
}
