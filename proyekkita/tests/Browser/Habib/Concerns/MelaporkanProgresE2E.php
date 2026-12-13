<?php

namespace Tests\Browser\habib\Concerns;

use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;

/**
 * Helper Dusk (browser sungguhan) untuk TC-PBI29-001 s.d. 020 (Test_Case_PBI-29_Kelompok_BB_SI4801.xlsx):
 * kandidat melaporkan progres pekerjaan lewat form sungguhan pada halaman Kesepakatan & Progres,
 * bukan lewat panggilan HTTP langsung.
 */
trait MelaporkanProgresE2E
{
    use BuildsProgressTestData;

    /** Login sebagai kandidat lalu klik menu "Kesepakatan & Progres" (belum membuka kesepakatan tertentu). */
    protected function bukaDaftarKandidatViaMenu(Browser $browser, User $candidate): Browser
    {
        $jeda = (int) env('DUSK_JEDA', 0);

        return $browser->loginAs($candidate)
            ->visit(route('kandidat.profil.edit'))
            ->pause($jeda)
            ->clickLink('Kesepakatan & Progres')
            ->waitFor('@daftar-kesepakatan')
            ->pause($jeda);
    }

    /** Lanjut dari daftar: klik tab (bila bukan 'active') lalu klik kartu kesepakatan, sampai detail terbuka. */
    protected function bukaDetailKandidatViaMenu(Browser $browser, User $candidate, Agreement $agreement, string $tab = 'active'): Browser
    {
        $jeda = (int) env('DUSK_JEDA', 0);

        $browser = $this->bukaDaftarKandidatViaMenu($browser, $candidate);

        if ($tab !== 'active') {
            $browser->waitForReload(fn (Browser $b) => $b->click("@tab-{$tab}"), 20)->pause($jeda);
        }

        $browser->waitFor("@kartu-kesepakatan-{$agreement->id}")->pause($jeda);

        return $browser->waitForReload(fn (Browser $b) => $b->click("@kartu-kesepakatan-{$agreement->id}"), 20)
            ->waitFor('@detail-kesepakatan')
            ->pause($jeda);
    }

    /** Isi form Laporkan Progres Pekerjaan dan klik "Kirim Pembaruan Progres"; menunggu halaman dimuat ulang. */
    protected function kirimProgres(Browser $browser, int|string $percentage, string $note): Browser
    {
        return $browser->waitFor('@form-progres')
            ->waitForReload(function (Browser $b) use ($percentage, $note) {
                $b->type('@input-persentase', (string) $percentage)
                    ->type('@catatan-progres', $note)
                    ->click('@kirim-progres');
            }, 20);
    }

    /** Set catatan lewat JS (dipakai untuk catatan 2000+ karakter, agar tidak mengetik ribuan tombol satu per satu). */
    protected function isiCatatanLewatSkrip(Browser $browser, string $note): Browser
    {
        $browser->driver->executeScript(
            "const el = document.querySelector('[dusk=\"catatan-progres\"]'); el.value = arguments[0]; el.dispatchEvent(new Event('input'));",
            [$note]
        );

        return $browser;
    }
}
