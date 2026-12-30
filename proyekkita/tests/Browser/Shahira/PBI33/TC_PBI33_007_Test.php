<?php

namespace Tests\Browser\Shahira\PBI33;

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
 * TC-PBI33-007 (sheet PBI-33, Test Case Kelompok BB SI4801 (4).xlsx) - Isian dipertahankan setelah galat, penghitung, dan tombol 'Mengirim…'.
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi33')]
#[Group('TC-PBI33-007')]
class TC_PBI33_007_Test extends DuskTestCase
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
     * TC-PBI33-007 - Isian dipertahankan setelah galat, penghitung, dan tombol 'Mengirim…'.
     */
    public function test_TC_PBI33_007_umpan_balik_form_versi_perbaikan(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI33 TC007');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => []], 'TC33-007');
            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama']]);
            $id = $k['Utama']['kesepakatan'];
            $this->umkmMemutuskanHasilLewatUi($browser, $k['Utama'], 'revision', 'Warna label terlalu gelap, mohon dibuat lebih terang.', 1);
            $v1 = $this->penyerahanDb($id)[0];
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->bukaPenyerahanHasil($browser, $k['Utama']['judul']);

            $tautan = 'https://figma.com/file/v2';
            $this->isiFormPenyerahan($browser, null, $tautan, str_repeat('a', 2001));
            $this->kirimPenyerahan($browser)
                ->assertSeeIn('@error-deskripsi', self::MSG_DESKRIPSI_MAKS)
                ->assertInputValue('@tautan-hasil', $tautan)
                ->assertSeeIn('@hitung-deskripsi', '2001/2000')
                ->assertSee('Deskripsi perubahan');

            $this->isiTeks($browser, '@deskripsi-hasil', str_repeat('b', 45));
            $browser->assertSeeIn('@hitung-deskripsi', '45/2000');
            $browser->script("window.addEventListener('submit', e => e.preventDefault(), true);");
            $browser->press('@kirim-penyerahan')
                ->waitUntil("document.querySelector('[dusk=\"kirim-penyerahan\"]').disabled === true")
                ->assertSeeIn('@kirim-penyerahan', 'Mengirim…');
            $this->assertCount(1, $this->penyerahanDb($id));
        });
    }
}
