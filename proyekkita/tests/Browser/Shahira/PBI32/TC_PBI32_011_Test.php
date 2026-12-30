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
 * TC-PBI32-011 (sheet PBI-32, Test Case Kelompok BB SI4801 (4).xlsx) - Dua keputusan dikirim berturut-turut (A) dan keputusan atas versi yang sudah berubah (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi32')]
#[Group('TC-PBI32-011')]
class TC_PBI32_011_Test extends DuskTestCase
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
     * TC-PBI32-011 - Dua keputusan dikirim berturut-turut (A) dan keputusan atas versi yang sudah berubah (B).
     */
    public function test_TC_PBI32_011_keputusan_ganda_dan_versi_berubah_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI32 TC011');
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, ['Utama' => [], 'B' => []], 'TC32-011');

            $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['Utama'], $k['B']]);
            $id = $k['Utama']['kesepakatan'];
            $v1 = $this->penyerahanDb($id)[0];

            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['Utama']);
            $hasil = $browser->driver->executeAsyncScript(<<<'JS'
                const selesai = arguments[arguments.length - 1];
                const form = document.querySelector('[dusk="form-keputusan"]');
                const kirim = (keputusan, catatan) => {
                    const data = new FormData(form);
                    data.set('decision', keputusan);
                    data.set('note', catatan);
                    return fetch(form.action, {method: 'POST', body: data, credentials: 'same-origin'})
                        .then(async r => ({status: r.status, teks: await r.text()}));
                };
                kirim('approve', '').then(a => kirim('revision', 'Ganti warna.').then(b => selesai([a, b])))
                    .catch(e => selesai([{status: 0, teks: String(e)}, {status: 0, teks: ''}]));
            JS);
            $this->assertSame(200, (int) $hasil[0]['status']);
            $this->assertStringContainsString($this->pesan(self::MSG_SETUJU, ['v' => 1]), $hasil[0]['teks']);
            $this->assertSame(200, (int) $hasil[1]['status'], 'Kiriman kedua tidak boleh menghasilkan error server.');
            $this->assertStringContainsString($this->pesan(self::MSG_SUDAH_DISETUJUI, ['v' => 1]), $hasil[1]['teks']);
            $this->assertSame('approved', $this->penyerahanDb($id)[0]->status);
            $this->assertCount(0, $this->revisiDb((int) $v1->id));

            // B: submission_id bukan versi terakhir kesepakatan B
            $this->bukaTinjauHasil($browser, $k['B']);
            $this->kirimKeputusanLangsung($browser, $k['B']['kesepakatan'], [['decision', 'approve'], ['submission_id', (string) $v1->id]])
                ->waitFor('@halaman-tinjau')
                ->assertSeeIn('.al.bad', self::MSG_VERSI_BERUBAH);
            $idB = $k['B']['kesepakatan'];
            $lama = $this->penyerahanDb($idB)[0];
            $this->assertSame('submitted', $lama->status);

            // Versi lama dalam kesepakatan yang sama, setelah V2 dikirim melalui UI.
            $this->simpanKeputusanTinjau($browser, 'revision', 'Perbaiki warna.');
            $this->keluar($browser);
            $this->masukSebagaiKandidat($browser, $kandidat);
            $this->kirimVersiPerbaikanLewatUi($browser, $k['B']['judul'], 2, null, 'https://figma.com/file/v2', 'Warna diperbaiki.');
            $this->keluar($browser);
            $this->masukSebagaiUmkm($browser);
            $this->bukaTinjauHasil($browser, $k['B']);
            $this->kirimKeputusanLangsung($browser, $idB, [
                ['decision', 'approve'], ['submission_id', (string) $lama->id],
            ])->waitFor('@halaman-tinjau')->assertSeeIn('.al.bad', self::MSG_VERSI_BERUBAH)
                ->assertRadioNotSelected('decision', 'approve');
            $versi = $this->penyerahanDb($idB);
            $this->assertSame(['revision_requested', 'submitted'], array_column($versi, 'status'));
            $this->assertNull($versi[1]->reviewed_at);
        });
    }
}
