<?php

namespace Tests\Browser\habib\Concerns;

use App\Models\User;
use Laravel\Dusk\Browser;

/**
 * Helper Dusk (browser sungguhan) untuk TC-PBI39-001 s.d. 010 (Test_Case_ProyekKita_PBI39.xlsx):
 * kandidat melihat Riwayat Pengalaman Kerja lewat menu samping, bukan hanya respons HTTP.
 *
 * Data precondition (akun, proyek, kesepakatan, evaluasi) disiapkan lewat factory/model -- bukan
 * lewat UI -- karena alur Susun/Setujui Kesepakatan (PBI-24/25/26) dan Evaluasi (PBI-37/38) sudah
 * punya test sendiri. Yang diuji Dusk di sini khusus langkah PBI-39: login sampai membuka halaman
 * Riwayat & Evaluasi lewat menu sungguhan di Chrome, lalu memeriksa apa yang benar-benar tampil.
 */
trait MemantauRiwayatE2E
{
    use BuildsHistoryTestData;

    /** Login sebagai kandidat lalu klik menu "Riwayat & Evaluasi" di sidebar. */
    protected function bukaRiwayatViaMenu(Browser $browser, User $candidate, ?string $tab = null): Browser
    {
        $jeda = (int) env('DUSK_JEDA', 0);

        $browser->loginAs($candidate)
            ->visit(route('kandidat.profil.edit'))
            ->pause($jeda)
            ->clickLink('Riwayat & Evaluasi')
            ->waitFor('@tab-riwayat')
            ->pause($jeda);

        if ($tab !== null) {
            $browser->waitForReload(fn (Browser $b) => $b->click("@tab-{$tab}"), 20)->pause($jeda);
        }

        return $browser;
    }
}
