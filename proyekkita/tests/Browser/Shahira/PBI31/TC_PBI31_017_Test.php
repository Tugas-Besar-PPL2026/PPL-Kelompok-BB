<?php

namespace Tests\Browser\Shahira\PBI31;

use Illuminate\Support\Facades\Route;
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
 * TC-PBI31-017 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Navigasi dan konsumsi data oleh PBI terkait.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-017')]
class TC_PBI31_017_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;

    /**
     * TC-PBI31-017 - Navigasi dan konsumsi data oleh PBI terkait.
     */
    public function test_TC_PBI31_017_integrasi_navigasi_dan_unduhan_umkm(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC017');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC31-017');
            $id = $k['Utama']['kesepakatan'];

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->klikTautan($browser, 'Kesepakatan & Progres')
                ->waitFor("@kartu-kesepakatan-{$id}")->click("@kartu-kesepakatan-{$id}")
                ->waitFor('@ke-penyerahan')
                ->click('@ke-penyerahan')->waitFor('@form-penyerahan')
                ->assertSeeIn('@judul-proyek', $k['Utama']['judul']);
            $this->isiFormPenyerahan($browser, $this->berkasUji('katalog_integrasi.pdf', 'pdf'), null, 'Hasil akhir.');
            $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1);
            $browser->assertPathIs($this->urlPenyerahan($id));
            $browser->click('@kembali-kesepakatan')->waitFor('@detail-kesepakatan')
                ->assertPathIs("/kandidat/kesepakatan/{$id}");
            $sub = $this->penyerahanDb($id)[0];
            $this->keluar($browser);

            $this->assertTrue(Route::has('umkm.kesepakatan.penyerahan.berkas'));
            $urlUmkm = route('umkm.kesepakatan.penyerahan.berkas', [$id, $sub->id], false);

            // UMKM pemilik proyek -> 200
            $this->masukSebagaiUmkm($browser);
            $browser->visitRoute('umkm.kesepakatan.show', $id)->waitFor('@ke-tinjau-hasil')
                ->click('@ke-tinjau-hasil')->waitFor('@unduh-berkas-terbaru')
                ->assertPathIs("/umkm/kesepakatan/{$id}/tinjau")
                ->assertSeeIn('@judul-proyek', $k['Utama']['judul'])
                ->assertAttribute('@unduh-berkas-terbaru', 'href', url($urlUmkm))
                ->click('@kembali-kesepakatan')->waitFor('@detail-kesepakatan')
                ->assertPathIs("/umkm/kesepakatan/{$id}");
            $this->assertSame(200, $this->ambilLewatBrowser($browser, $urlUmkm)['status']);
            $this->keluar($browser);

            // UMKM lain tidak boleh mengetahui keberadaan berkas.
            $kode = $this->kodeUnik();
            $this->daftar($browser, 'umkm', "UMKM Lain Dusk {$kode}", "dusk.umkm.lain.{$kode}@proyekkita.test", self::SANDI_E2E);
            $this->assertSame(404, $this->ambilLewatBrowser($browser, $urlUmkm)['status']);
        });
    }
}
