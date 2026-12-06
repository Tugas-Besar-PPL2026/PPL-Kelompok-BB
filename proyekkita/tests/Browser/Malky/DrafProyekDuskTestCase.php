<?php

namespace Tests\Browser\Malky;

use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Concerns\DataUjiProyekBrowser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

/**
 * Base class Dusk PBI-9 (Draf Proyek), PBI-10 (Skema Pembayaran), dan PBI-11 (Ajukan Moderasi). File ini BUKAN test case.
 * Test case ada di folder PBI9, PBI10, dan PBI11, satu file untuk setiap test case.
 * Data precondition memakai nilai tetap sesuai dokumen test case (Rina Kartika, Kopi Nusantara).
 * Langkah dilakukan seperti pengguna: masuk lewat halaman Masuk, berpindah halaman lewat menu dan tombol.
 */
abstract class DrafProyekDuskTestCase extends DuskTestCase
{
    use DataUjiProyekBrowser;
    use UsesDuskTestDatabase;

    protected const JUDUL = 'Redesain Katalog Digital & Label Kemasan Kopi Nusantara';

    protected const JUDUL_AWAL = 'Redesain Label Kemasan Kopi Arabika Gayo';

    protected const KONDISI_SEKALI = 'Dibayar penuh setelah file desain final diserahkan dan disetujui';

    protected const TERMIN_1 = 'Uang muka setelah kesepakatan berstatus aktif';

    protected const TERMIN_2 = 'Pelunasan setelah hasil akhir disetujui UMKM';

    protected const DESKRIPSI_PERBAIKAN = 'Kopi Nusantara membutuhkan desainer untuk memperbarui label kemasan kopi Arabika Gayo ukuran 250 gram dan 1 kilogram. File akhir wajib dalam format AI dan PDF siap cetak.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataMaster();
    }

    /** Klik Simpan sebagai Draf (halaman Buat) atau Simpan Perubahan (halaman Ubah Draf). */
    protected function simpanDraf(Browser $browser): Browser
    {
        return $this->tekan($browser, '@simpan-draf');
    }

    /** Klik Tinjau & Ajukan di kepala halaman form. */
    protected function tinjauAjukan(Browser $browser): Browser
    {
        return $this->tekan($browser, '@tinjau-ajukan');
    }

    /** Pilih Sekali bayar lalu isi kondisi pembayaran. */
    protected function pilihSekaliBayar(Browser $browser, string $kondisi): Browser
    {
        $browser->click('@cara-sekali');

        return $this->isiKondisiTermin($browser, 1, $kondisi);
    }

    /** Pilih Bertahap lalu isi termin: [[nominal, kondisi], ...]. */
    protected function pilihBertahap(Browser $browser, array $termin): Browser
    {
        $browser->click('@cara-bertahap')
            ->waitUntil("document.querySelectorAll('#tabel-termin tbody .baris-termin').length >= 2");

        foreach ($termin as $i => [$nominal, $kondisi]) {
            $this->isiNominalTermin($browser, $i + 1, $nominal);
            $this->isiKondisiTermin($browser, $i + 1, $kondisi);
        }

        return $browser;
    }

    protected function jumlahBarisTermin(Browser $browser): int
    {
        return count($browser->elements('#tabel-termin tbody .baris-termin'));
    }

    protected function nominalTermin(int $baris): string
    {
        return "#tabel-termin tbody tr:nth-child({$baris}) .term-amount";
    }

    protected function kondisiTermin(int $baris): string
    {
        return "#tabel-termin tbody tr:nth-child({$baris}) [name$=\"[condition]\"]";
    }

    protected function tombolHapusTermin(int $baris): string
    {
        return "#tabel-termin tbody tr:nth-child({$baris}) .hapus-termin";
    }

    /** Termin tersimpan: [[nomor, nominal, kondisi], ...]. */
    protected function terminTersimpan(Project $project): array
    {
        return $project->paymentTerms()->orderBy('term_number')->get()
            ->map(fn ($term) => [$term->term_number, (float) $term->amount, $term->condition])
            ->all();
    }

    /** Lanjutkan Draf lalu Tinjau & Ajukan sampai halaman Tinjau terbuka. */
    protected function bukaHalamanTinjau(Browser $browser, Project $project): Browser
    {
        $this->lanjutkanDraf($browser, $project);

        return $this->tinjauAjukan($browser)
            ->waitFor('@status-proyek', 15)
            ->assertPathIs("/umkm/proyek/{$project->id}/tinjau");
    }

    /** Centang pernyataan lalu klik Ajukan untuk Moderasi. */
    protected function ajukan(Browser $browser): Browser
    {
        return $browser->check('@pernyataan')
            ->waitUntilEnabled('@ajukan-moderasi')
            ->clickAndWaitForReload('@ajukan-moderasi');
    }
}
