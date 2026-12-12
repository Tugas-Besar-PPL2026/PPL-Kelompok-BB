<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-009 (Positif) - Tandai satu notifikasi sebagai dibaca.
 *
 * Precondition: akun kandidat (lewat UI) memiliki 3 notifikasi belum dibaca (data uji).
 * Expected    : Notifikasi tersebut berubah dibaca tanpa pindah halaman; badge lonceng berubah dari 3 menjadi 2.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-009')]
class TC_PBI41_009_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_009_tandai_satu_dibaca(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $ids = $this->buatNotifikasiUji($this->idPengguna($kandidat), 3, 3);
            $target = $ids[3];

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $kandidat);
            $this->bukaLewatLonceng($browser);
            $this->assertSame(3, $this->angkaBadge($browser));

            // Langkah 6: klik 'Tandai dibaca' pada satu notifikasi.
            $browser->waitForReload(fn (Browser $b) => $b->click("@tandai-dibaca-{$target}"), 20);

            // Langkah 7: daftar dan badge.
            $browser->assertPathIs('/notifikasi')
                ->assertMissing("@tandai-dibaca-{$target}");
            $this->assertSame('dibaca', $this->statusTampil($browser, $target));
            $this->assertSame('belum-dibaca', $this->statusTampil($browser, $ids[1]));
            $this->assertSame(2, $this->angkaBadge($browser), 'Badge berubah dari 3 menjadi 2.');
            $this->bukti($browser, 'TC_PBI41_009');

            $this->assertTrue($this->sudahDibaca($target));
            $this->assertSame(2, $this->jumlahBelumDibaca($this->idPengguna($kandidat)));
        });
    }
}
