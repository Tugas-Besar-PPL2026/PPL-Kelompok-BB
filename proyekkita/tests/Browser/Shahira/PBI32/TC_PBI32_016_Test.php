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
 * TC-PBI32-016 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Deskripsi kandidat dan catatan UMKM berisi tag script.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-016')]
class TC_PBI32_016_Test extends DuskTestCase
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
     * TC-PBI32-016 - Deskripsi kandidat dan catatan UMKM berisi tag script.
     */
    public function test_TC_PBI32_016_script_pada_deskripsi_dan_catatan_tampil_sebagai_teks(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC016');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC32-016');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama'] + ['deskripsi' => '<script>alert(1)</script>']]);

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);
            $this->assertTidakAdaDialogAlert($browser);
            $browser->assertSeeIn('@deskripsi-terbaru', '<script>alert(1)</script>');
            $this->simpanKeputusanTinjau($browser, 'revision', '<script>alert(2)</script>')
                ->assertSeeIn('@catatan-baris-1', '<script>alert(2)</script>');
            $this->assertTidakAdaDialogAlert($browser);
            $this->keluar($browser);

            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul'])
                ->assertSeeIn('@isi-catatan-revisi', '<script>alert(2)</script>');
            $this->assertTidakAdaDialogAlert($browser);
        });
    }
}
