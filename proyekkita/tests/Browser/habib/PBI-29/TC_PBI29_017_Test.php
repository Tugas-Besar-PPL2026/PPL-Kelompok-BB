<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-017: Pengecekan persistensi data dan pengiriman ganda.
 * Data progres tetap tersimpan setelah muat ulang dan login ulang (diuji di sini).
 *
 * Bagian "klik ganda tidak menggandakan laporan" bergantung pada tombol yang dinonaktifkan
 * lewat JavaScript saat submit (lihat _form-progres.blade.php) dan hanya dapat diverifikasi
 * lewat Dusk/browser sungguhan (M19: "Rekomendasi pengujian Dusk"); tidak ada penjagaan
 * idempotensi di server karena BR-29-05 memperbolehkan persentase yang sama dikirim ulang,
 * sehingga tidak diuji di sini.
 */
class TC_PBI29_017_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_017_data_tetap_tersimpan_setelah_muat_ulang_dan_login_ulang(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement();
        $candidate = $this->candidateOf($agreement);

        $this->actingAs($candidate)
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 30, 'note' => 'Brief dan referensi visual sudah dipelajari.',
            ])
            ->assertSessionHas('success', 'Pembaruan progres berhasil dikirim.');

        // "Muat ulang" setelah redirect hanyalah GET biasa (pola Post/Redirect/Get); tidak ada kiriman ulang.
        $this->actingAs($candidate)
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('1 pembaruan');

        // Login ulang (sesi baru) dengan akun yang sama.
        $this->post(route('logout'));
        $this->actingAs($candidate)
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertSee('Brief dan referensi visual sudah dipelajari.');

        $this->assertDatabaseCount('progress_updates', 1);
    }
}

