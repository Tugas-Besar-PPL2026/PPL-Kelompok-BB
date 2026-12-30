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
use Tests\Browser\Concerns\PeninjauanHasilE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI31-012 (sheet PBI-31, Test Case Kelompok BB SI4801 (4).xlsx) - Kesepakatan tidak Aktif (A) dan berubah tidak Aktif setelah halaman dibuka (B).
 *
 * Persiapan melalui UI PBI-24/25. MySQL proyekkita_dusk hanya dibaca untuk verifikasi.
 */
#[Group('e2e-penyerahan')]
#[Group('pbi31')]
#[Group('TC-PBI31-012')]
class TC_PBI31_012_Test extends DuskTestCase
{
    use AlurE2EPenyerahan;
    // use JedaDemonstrasiE2E; // Aktifkan saat demonstrasi (jeda antar aksi browser).
    use BerkasUjiPenyerahanE2E;
    use DataDefaultPbi16E2E;
    use MenjagaDatabaseE2E;
    use PersiapanLamaranE2E;
    use PersiapanPenyerahanE2E;
    use PeninjauanHasilE2E;

    /**
     * TC-PBI31-012 - Kesepakatan tidak Aktif (A) dan berubah tidak Aktif setelah halaman dibuka (B).
     */
    public function test_TC_PBI31_012_kesepakatan_tidak_aktif_dan_berubah_saat_halaman_terbuka(): void
    {
        $this->browse(function (Browser $browser, Browser $lain) {
            $kandidat = $this->siapkanKandidatTambahan($browser, 'PBI31 TC012');
            $statusTidakAktif = ['draft', 'sent', 'rejected', 'cancelled'];
            if ($this->buktiTerminTersedia()) {
                $statusTidakAktif[] = 'completed';
            }
            $rencana = [];
            foreach ($statusTidakAktif as $status) {
                $rencana[$status] = ['status' => in_array($status, ['cancelled', 'completed'], true) ? 'active' : $status];
            }
            $rencana['aktif'] = [];
            $k = $this->siapkanKesepakatanLewatUi($browser, $kandidat, $rencana, 'TC31-012');
            $this->batalkanLewatUi($lain, $kandidat, $k['cancelled']['kesepakatan']);
            if (isset($k['completed'])) {
                $this->serahkanVersi1UntukKesepakatan($browser, $kandidat, [$k['completed']]);
                $this->umkmMemutuskanHasilLewatUi($browser, $k['completed'], 'approve', null, 1);
                $this->selesaikanLewatUi($browser, $kandidat, $k['completed']['kesepakatan']);
            }
            $isian = [['result_link', 'https://figma.com/file/abc'], ['description', 'Hasil akhir.']];

            $this->masukSebagaiKandidat($browser, $kandidat);

            // A: form tidak tampil; request langsung ditolak dengan pesan sesuai status
            foreach ($statusTidakAktif as $status) {
                // Akses URL pemilik langsung: tombol navigasi disembunyikan ketika status tidak aktif.
                $browser->visit($this->urlPenyerahan($k[$status]['kesepakatan']))
                    ->waitFor('@halaman-penyerahan')
                    ->assertSee('Penyerahan Hasil Pekerjaan')
                    ->assertSeeIn('@judul-proyek', $k[$status]['judul'])
                    ->assertMissing('@form-penyerahan')
                    ->assertSeeIn('@info-penyerahan', self::MSG_STATUS_KESEPAKATAN[$status]);

                $this->kirimPenyerahanLangsung($browser, $k[$status]['kesepakatan'], $isian)
                    ->waitFor('@halaman-penyerahan')
                    ->assertSeeIn('.al.bad', self::MSG_STATUS_KESEPAKATAN[$status]);

                $this->assertCount($status === 'completed' ? 1 : 0, $this->penyerahanDb($k[$status]['kesepakatan']), "Status {$status}: tidak boleh tersimpan.");
            }

            // B: dibatalkan setelah halaman dibuka
            $this->bukaPenyerahanHasil($browser, $k['aktif']['judul']);
            $this->isiFormPenyerahan($browser, null, 'https://figma.com/file/abc', 'Hasil akhir.');
            $this->batalkanLewatUi($lain, $kandidat, $k['aktif']['kesepakatan']);
            $this->kirimPenyerahan($browser)->assertSeeIn('.al.bad', self::MSG_STATUS_KESEPAKATAN['cancelled']);

            $this->assertCount(0, $this->penyerahanDb($k['aktif']['kesepakatan']));
            if (! isset($k['completed'])) {
                $this->markTestIncomplete('Status Selesai belum diuji karena DUSK_BUKTI_TERMIN belum tersedia.');
            }
        });
    }
}
