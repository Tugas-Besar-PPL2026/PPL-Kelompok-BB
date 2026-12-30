<?php

namespace Tests\Browser\Shahira\PBI31;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\AlurE2EPenyerahan;
use Tests\Browser\Concerns\JedaDemonstrasiE2E;
use Tests\Browser\Concerns\BerkasUjiPenyerahanE2E;
use Tests\Browser\Concerns\DataDefaultPbi16E2E;
use Tests\Browser\Concerns\MenjagaDatabaseE2E;
use Tests\Browser\Concerns\PersiapanLamaranE2E;
use Tests\Browser\Concerns\PersiapanPenyerahanE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI31-016 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Akses route oleh UMKM, Admin, tamu, kandidat lain, ID tidak ada (A); akses berkas oleh pihak tidak berhak (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-016')]
class TC_PBI31_016_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-016 - Akses route oleh UMKM, Admin, tamu, kandidat lain, ID tidak ada (A); akses berkas oleh pihak tidak berhak (B).
     */
    public function test_TC_PBI31_016_hak_akses_halaman_dan_berkas_penyerahan(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC016');
            $rina = $this->siapkanKandidatTambahan($browser, 'PBI31 Rina');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['A1' => [], 'A2' => []], 'TC31-016');
            $id1 = $k['A1']['kesepakatan'];
            $id2 = $k['A2']['kesepakatan'];
            $url = $this->urlPenyerahan($id1);
            $isian = [['result_link', 'https://figma.com/file/abc'], ['description', 'Hasil akhir.']];

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->serahkanVersi1LewatUi($browser, $k['A1']['judul'], $this->berkasUji('katalog_a1.pdf', 'pdf'), null, 'Hasil A1.');
            $this->serahkanVersi1LewatUi($browser, $k['A2']['judul'], $this->berkasUji('katalog_a2.pdf', 'pdf'), null, 'Hasil A2.');
            $sub1 = $this->penyerahanDb($id1)[0];
            $sub2 = $this->penyerahanDb($id2)[0];
            $this->keluar($browser);

            // A1-A2: UMKM dan Admin -> 403 (GET dan POST)
            foreach ([
                ['masuk' => fn () => $this->masukSebagaiUmkm($browser), 'beranda' => '/umkm/profil'],
                ['masuk' => fn () => $this->masukSebagaiAdmin($browser), 'beranda' => '/admin/data-master'],
            ] as $aktor) {
                ($aktor['masuk'])();
                $browser->visit($url);
                $this->assertHalamanGalat($browser, 403, 'Anda tidak memiliki akses ke halaman ini.');
                $browser->visit($aktor['beranda']);
                $this->kirimFormManipulasi($browser, 'POST', $url, $isian);
                $this->assertHalamanGalat($browser, 403, 'Anda tidak memiliki akses ke halaman ini.');
                $browser->visit($aktor['beranda']);
                $this->keluar($browser);
            }

            // A3: tamu -> login
            $browser->visit($url)->waitForLocation('/login')->assertPathIs('/login');

            // A4 & B1: kandidat lain -> 404 untuk halaman dan berkas
            $this->masukSebagaiKandidat($browser, $rina);
            $browser->visit($url);
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit('/kandidat/profil');
            $this->kirimFormManipulasi($browser, 'POST', $url, $isian);
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit($this->urlBerkas($id1, (int) $sub1->id));
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit('/kandidat/profil');
            $this->keluar($browser);

            // A5: ID kesepakatan tidak ada; B2: ID versi milik kesepakatan lain
            $this->masukSebagaiKandidat($browser, $kandidat);
            $browser->visit($this->urlPenyerahan($this->idTidakAda('agreements', 99999)));
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit($this->urlBerkas($id1, (int) $sub2->id));
            $this->assertHalamanGalat($browser, 404, 'Not Found');

            $this->assertCount(1, $this->penyerahanDb($id1));
            $this->assertCount(1, $this->penyerahanDb($id2));
            $hilang = $this->penyerahanTanpaBerkasFisik();
            $browser->visit('/kandidat/profil');
            $this->keluar($browser);
            $this->masukSebagaiKandidat($browser, $this->kandidatDefault());
            $browser->visit($this->urlBerkas((int) $hilang->agreement_id, (int) $hilang->id));
            $this->assertHalamanGalat($browser, 404, self::MSG_BERKAS_TIDAK_ADA);
            $browser->visit($this->urlPenyerahan((int) $hilang->agreement_id))
                ->waitFor('@halaman-penyerahan')->assertPresent("@berkas-hilang-{$hilang->version_number}");
        });
    }
}
