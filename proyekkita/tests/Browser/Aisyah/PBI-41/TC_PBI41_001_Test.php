<?php

namespace Tests\Browser\Aisyah\PBI41;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-001 (Positif) - Daftar notifikasi dengan paginasi 20 per halaman.
 *
 * Precondition: akun kandidat (didaftarkan lewat UI) memiliki 25 notifikasi milik sendiri dengan waktu berbeda,
 *               10 belum dibaca (data uji).
 * Expected    : Halaman 1 menampilkan 20 notifikasi terbaru (created_at terbesar di atas), halaman 2 menampilkan
 *               5 sisanya. Setiap item menampilkan label jenis, pesan, waktu; yang belum dibaca diberi penanda.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-001')]
class TC_PBI41_001_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_001_daftar_urut_terbaru_20_per_halaman(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->daftarKandidat($browser, 'K1');
            $pesan = fn (int $nomor) => "Notifikasi uji {$this->kodeTc} nomor {$nomor} ({$this->stempel}).";
            $this->buatNotifikasiUji($this->idPengguna($kandidat), 25, 10, ['type' => 'lamaran_status', 'pesan' => $pesan]);

            // Langkah 1-5: login kandidat, klik lonceng.
            $this->masuk($browser, $kandidat);
            $this->assertSame(10, $this->angkaBadge($browser), 'Badge lonceng menampilkan 10 belum dibaca.');
            $this->bukaLewatLonceng($browser);

            // Langkah 6: urutan, jumlah item, dan penanda belum dibaca.
            $harapanHalaman1 = array_map($pesan, range(25, 6));
            $this->assertSame($harapanHalaman1, $this->pesanTampil($browser), 'Halaman 1: 20 notifikasi terbaru, terbaru di atas.');
            $this->assertCount(20, $this->jenisTampil($browser), 'Setiap item menampilkan label jenis.');
            $this->assertSame(['Lamaran'], array_values(array_unique($this->jenisTampil($browser))));
            $this->assertCount(20, $browser->elements('@waktu-notifikasi'), 'Setiap item menampilkan waktu.');
            $this->assertCount(10, $browser->elements('@penanda-belum-dibaca'), '10 notifikasi belum dibaca diberi penanda.');
            $browser->assertSee('Halaman 1 dari 2');
            $this->bukti($browser, 'TC_PBI41_001_halaman1');

            // Langkah 7: klik halaman 2.
            $browser->click('@halaman-berikutnya')
                ->waitForText('Halaman 2 dari 2', 20)
                ->assertQueryStringHas('page', '2');
            $this->assertSame(array_map($pesan, range(5, 1)), $this->pesanTampil($browser), 'Halaman 2: 5 notifikasi sisanya.');
            $this->assertCount(0, $browser->elements('@penanda-belum-dibaca'), 'Notifikasi lama di halaman 2 sudah dibaca.');
            $this->bukti($browser, 'TC_PBI41_001_halaman2');
        });
    }
}
