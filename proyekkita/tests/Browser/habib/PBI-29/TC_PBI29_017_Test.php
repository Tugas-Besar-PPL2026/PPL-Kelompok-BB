<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-017 (Dusk): Pengecekan persistensi data dan pengiriman ganda.
 * Data progres tetap tersimpan setelah muat ulang dan login ulang.
 *
 * Bagian "klik ganda tidak menggandakan laporan" bergantung pada tombol yang dinonaktifkan lewat
 * JavaScript tepat saat submit (lihat _form-progres.blade.php); mengklik dua kali dalam sepersekian
 * detik sebelum navigasi halaman selesai adalah race condition yang tidak dapat diuji secara
 * deterministik lewat Dusk. Tidak ada penjagaan idempotensi di server karena BR-29-05 memperbolehkan
 * persentase yang sama dikirim ulang, sehingga tidak diuji di sini.
 */
class TC_PBI29_017_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_017_data_tetap_tersimpan_setelah_muat_ulang_dan_login_ulang(): void
    {
        $agreement = $this->makeAgreement();
        $candidate = $this->candidateOf($agreement);
        $note = 'Brief dan referensi visual sudah dipelajari.';

        $this->browse(function (Browser $browser) use ($candidate, $agreement, $note) {
            $browser = $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement);
            $this->kirimProgres($browser, 30, $note)
                ->assertSee('Pembaruan progres berhasil dikirim.');

            // "Muat ulang" halaman: pola Post/Redirect/Get, GET biasa tanpa kiriman ulang form.
            $browser->refresh()
                ->waitFor('@riwayat-progres')
                ->assertSeeIn('@riwayat-progres', '1 pembaruan')
                ->screenshot('TC_PBI29_017_setelah_muat_ulang');

            // Login ulang (sesi baru) dengan akun yang sama.
            $browser->logout()
                ->loginAs($candidate)
                ->visit(route('kandidat.kesepakatan.show', $agreement))
                ->waitFor('@riwayat-progres')
                ->assertSee($note)
                ->screenshot('TC_PBI29_017_setelah_login_ulang');
        });

        $this->assertDatabaseCount('progress_updates', 1);
    }
}
