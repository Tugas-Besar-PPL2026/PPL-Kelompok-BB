<?php

namespace Tests\Browser\Shahira\PBI32;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\AlurE2EPenyerahan;
use Tests\Browser\Concerns\JedaDemonstrasiE2E;
use Tests\Browser\Concerns\BerkasUjiPenyerahanE2E;
use Tests\Browser\Concerns\DataDefaultPbi16E2E;
use Tests\Browser\Concerns\MenjagaDatabaseE2E;
use Tests\Browser\Concerns\PeninjauanHasilE2E;
use Tests\Browser\Concerns\PersiapanLamaranE2E;
use Tests\Browser\Concerns\PersiapanPenyerahanE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI32-017 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Tombol 'Tinjau Hasil' pada detail pelamar.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-017')]
class TC_PBI32_017_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PeninjauanHasilE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI32-017 - Tombol 'Tinjau Hasil' pada detail pelamar.
     */
    public function test_TC_PBI32_017_tombol_tinjau_hasil_di_detail_pelamar(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC017');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC32-017');

            // Proyek kedua: kandidat diterima lewat UI tetapi belum memiliki kesepakatan.
            $judulTanpa = 'Dusk TC32-017 TanpaKesepakatan '.$this->kodeUnik();
            $proyekTanpa = $this->terbitkanProyek($browser, [$judulTanpa])[$judulTanpa];
            $this->kandidatMelamarLewatUi($browser, $kandidat, [$judulTanpa]);
            $this->umkmMemutuskanLewatUi($browser, $kandidat['nama'], [[$proyekTanpa, 'accept', null]]);
            $lamaranTanpa = (int) $this->lamaranDb($kandidat['email'], $proyekTanpa)->id;

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);
            $aktif = $browser->script("return [...document.querySelectorAll('a.mi.on')].map(a => a.textContent.trim());")[0];
            $this->assertContains('Kesepakatan & Progres', $aktif);

            $id = $k['Utama']['kesepakatan'];
            $browser->visitRoute('umkm.kesepakatan.index', ['status' => 'active'])->waitFor('@tab-active');
            while (! $browser->element("@tinjau-kesepakatan-{$id}") && $browser->element('a[rel="next"]')) {
                $this->tandaiHalamanLama($browser);
                $browser->click('a[rel="next"]');
                $this->tungguHalamanBaru($browser);
            }
            $browser->waitFor("@tinjau-kesepakatan-{$id}")->click("@tinjau-kesepakatan-{$id}")
                ->waitFor('@halaman-tinjau')->assertPathIs($this->urlTinjau($id))
                ->assertSeeIn('@judul-proyek', $k['Utama']['judul']);
            $this->bukaSeleksiProyek($browser, $proyekTanpa);
            $this->tandaiHalamanLama($browser);
            $browser->click("@lihat-pelamar-{$lamaranTanpa}");
            $this->tungguHalamanBaru($browser)->waitForText('Detail Pelamar')->assertMissing("@tinjau-hasil-{$lamaranTanpa}");
        });
    }
}
