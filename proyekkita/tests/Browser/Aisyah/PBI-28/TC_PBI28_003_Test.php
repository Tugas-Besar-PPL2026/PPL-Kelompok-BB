<?php

namespace Tests\Browser\Aisyah\PBI28;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\TanggapanPembatalanDuskTestCase;

/**
 * TC-PBI28-003 (Positif) - Kuota proyek kembali tersedia setelah pembatalan disetujui.
 *
 * Precondition: proyek berkuota 1 dengan 1 kandidat diterima (sisa kuota 0) dan kesepakatan Aktif;
 *               kandidat lain melamar (Menunggu Keputusan); UMKM sudah mengajukan pembatalan.
 * Expected    : Eksplor Proyek menampilkan 'Sisa kuota 1 dari 1 orang'. UMKM berhasil menerima pelamar lain.
 *               Status lamaran kandidat yang kesepakatannya dibatalkan tetap Diterima di riwayat.
 */
#[Group('pbi28')]
#[Group('TC-PBI28-003')]
class TC_PBI28_003_Test extends TanggapanPembatalanDuskTestCase
{
    public function test_TC_PBI28_003_kuota_kembali_setelah_disetujui(): void
    {
        $this->browse(function (Browser $browser) {
            // Precondition lewat UI: kuota 1, pelamar lain menunggu, kandidat K1 Diterima + kesepakatan Aktif.
            $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
            $proyek = $this->siapkanProyekTerbit($browser, $umkm, self::LABEL_PROYEK, 1, true);
            $pelamarLain = $this->daftarKandidat($browser, 'K2');
            $this->lamar($browser, $pelamarLain, $proyek);
            $k1 = $this->tambahKesepakatan($browser, $umkm, $proyek, 'K1', 'aktif');
            $id = $k1['kesepakatan'];
            $this->ajukanSebagai($browser, $umkm, $id, self::ALASAN_UMKM);

            // Langkah 1-6: kandidat K1 menyetujui pembatalan.
            $this->masuk($browser, $k1['kandidat']);
            $this->bukaPermintaanLewatDetail($browser, 'kandidat', $id);
            $this->pilihTanggapan($browser, 'setujui');
            $this->kirimTanggapan($browser);
            $browser->assertSee(self::PESAN_DISETUJUI);

            // Langkah 7: Eksplor Proyek, cari proyek tersebut.
            $browser->clickLink('Eksplor Proyek')
                ->waitForLocation('/kandidat/proyek', 20)
                ->type('@cari-proyek', $proyek['judul']);
            $browser->waitForReload(fn (Browser $b) => $b->click('@terapkan-filter'), 20)
                ->waitForText($proyek['judul'], 20);
            $kartu = $browser->script(sprintf(
                "const k = [...document.querySelectorAll('[dusk=\"kartu-proyek\"]')].find(a => a.innerText.includes(%s)); return k ? k.innerText : '';",
                json_encode($proyek['judul'])
            ))[0];
            $this->assertStringContainsString('Sisa kuota', $kartu);
            $this->assertStringContainsString('1 dari 1 orang', $kartu, 'Sisa kuota kembali 1 dari 1 orang.');
            $this->bukti($browser, 'TC_PBI28_003_eksplor');
            $this->keluar($browser);

            // Langkah 8: UMKM menerima pelamar lain lewat Seleksi Kandidat (helper memastikan 'Pelamar berhasil diterima.').
            $lamaranLain = $this->putuskan($browser, $umkm, $proyek, $pelamarLain, 'accept');
            $this->assertSame(ApplicationStatus::Accepted, Application::query()->findOrFail($lamaranLain)->status);

            // Riwayat lamaran kandidat K1 tetap memuat status Diterima.
            $this->masuk($browser, $umkm);
            $browser->visit("/umkm/seleksi/pelamar/{$k1['lamaran']}")
                ->waitForText('Riwayat Status Lamaran', 20)
                ->assertSee('Diterima');
            $this->bukti($browser, 'TC_PBI28_003_riwayat');

            $this->assertTrue(
                Application::query()->findOrFail($k1['lamaran'])->statusHistories()->where('status', ApplicationStatus::Accepted->value)->exists(),
                'Riwayat lamaran kandidat K1 tetap memuat status Diterima.'
            );
        });
    }
}
