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
 * TC-PBI32-014 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Akses oleh kandidat, Admin, tamu, UMKM lain, dan ID tidak ada.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-014')]
class TC_PBI32_014_Test extends DuskTestCase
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
     * TC-PBI32-014 - Akses oleh kandidat, Admin, tamu, UMKM lain, dan ID tidak ada.
     */
    public function test_TC_PBI32_014_hak_akses_halaman_tinjau(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC014');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC32-014');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];

            $url = $this->urlTinjau($id);
            $isian = [['decision', 'approve'], ['submission_id', (string) $v1->id]];

            foreach ([
                ['masuk' => fn () => $this->masukSebagaiKandidat($browser, $kandidat), 'beranda' => '/kandidat/profil'],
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

            $browser->visit($url)->waitForLocation('/login')->assertPathIs('/login');

            $kode = $this->kodeUnik();
            $this->daftar($browser, 'umkm', "UMKM Lain Dusk {$kode}", "dusk.umkm.lain.{$kode}@proyekkita.test", self::SANDI_E2E);
            $browser->visit($url);
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit('/umkm/profil');
            $this->kirimFormManipulasi($browser, 'POST', $url, $isian);
            $this->assertHalamanGalat($browser, 404, 'Not Found');
            $browser->visit('/umkm/profil');
            $this->keluar($browser);

            $this->masukSebagaiUmkm($browser);
            $browser->visit($this->urlTinjau($this->idTidakAda('agreements', 99999)));
            $this->assertHalamanGalat($browser, 404, 'Not Found');

            $this->assertSame('submitted', $this->penyerahanDb($id)[0]->status);
        });
    }
}
