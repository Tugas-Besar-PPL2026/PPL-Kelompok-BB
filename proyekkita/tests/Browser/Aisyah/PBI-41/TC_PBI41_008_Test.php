<?php

namespace Tests\Browser\Aisyah\PBI41;

use App\Models\Agreement;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-008 (Negatif) - Data terkait sudah tidak tersedia.
 *
 * Precondition: akun kandidat (lewat UI) memiliki notifikasi kesepakatan yang related_id-nya menunjuk data yang
 *               tidak ada (data uji).
 * Expected    : Notifikasi tetap ditandai dibaca. Pengguna kembali ke halaman Notifikasi dengan pesan
 *               'Data terkait notifikasi ini sudah tidak tersedia.'.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-008')]
class TC_PBI41_008_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_008_data_terkait_hilang_kembali_ke_notifikasi(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $tidakAda = (int) Agreement::query()->max('id') + 99999;
            $notifikasiId = $this->buatNotifikasiUji($this->idPengguna($kandidat), 1, 1, [
                'type' => 'kesepakatan_dikirim',
                'related_type' => 'agreement',
                'related_id' => $tidakAda,
                'pesan' => fn () => "Kesepakatan uji {$this->kodeTc} yang datanya sudah tidak ada ({$this->stempel}).",
            ])[1];

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $kandidat);
            $this->bukaLewatLonceng($browser);

            // Langkah 6: klik notifikasi tersebut.
            $browser->click("@lihat-aktivitas-{$notifikasiId}")
                ->waitForText('Data terkait notifikasi ini sudah tidak tersedia.', 20)
                ->assertPathIs('/notifikasi');
            $this->assertSame('dibaca', $this->statusTampil($browser, $notifikasiId));
            $this->bukti($browser, 'TC_PBI41_008');

            $this->assertTrue($this->sudahDibaca($notifikasiId), 'Notifikasi tetap ditandai dibaca.');
        });
    }
}
