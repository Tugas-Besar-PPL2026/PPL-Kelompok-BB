<?php

namespace Tests\Browser\Shahira\PBI31;

use Carbon\Carbon;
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
 * TC-PBI31-016 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Tenggat kesepakatan sudah lewat dan progres belum 100%.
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
     * TC-PBI31-016 - Tenggat kesepakatan sudah lewat dan progres belum 100%.
     */
    public function test_TC_PBI31_016_tenggat_lewat_dan_progres_belum_100_tetap_diterima(): void
    {
        $this->browse(function (Browser $browser) {
            // PBI-24 menolak tenggat lampau. Gunakan kesepakatan uji yang dibuat lewat UI sebelumnya.
            $id = (int) env('DUSK_KESEPAKATAN_LEWAT');
            if (! $id) {
                $this->markTestSkipped('Perlu kesepakatan aktif kandidat uji dengan tenggat kemarin, progres 60%, tanpa penyerahan.');
            }
            $kemarin = Carbon::yesterday();
            $this->masukSebagaiKandidat($browser, $this->kandidatDefault());
            $browser->visitRoute('kandidat.kesepakatan.show', $id)->waitFor('@ke-penyerahan')
                ->click('@ke-penyerahan')->waitFor('@form-penyerahan')
                ->assertSeeIn('@tenggat-lewat', 'Melewati tenggat '.$this->tanggalIndonesia($kemarin))
                ->assertSeeIn('@tahapan', 'Progres 60%');

            $this->isiFormPenyerahan($browser, null, 'https://figma.com/file/abc', 'Hasil akhir.');
            $this->kirimPenyerahan($browser)
                ->assertSee(self::MSG_SUKSES_V1)
                ->assertSeeIn('@status-versi-1', 'Menunggu Tinjauan');

            $this->assertCount(1, $this->penyerahanDb($id));
        });
    }
}
