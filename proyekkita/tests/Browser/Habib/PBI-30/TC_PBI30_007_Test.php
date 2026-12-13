<?php

namespace Tests\Browser\habib\PBI30;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI30-007 (Dusk): Pengecekan kesepakatan yang belum aktif.
 * Kesepakatan Menunggu Persetujuan (belum Aktif) menampilkan status kesepakatan dan riwayat
 * progres kosong, tanpa error dan tanpa tombol ubah/hapus.
 * [Acceptance Criteria] AC-30.3 (BR-30-04). Bergantung pada keputusan D-01.
 *
 * Catatan: excel menyebut "kartu info yang menjelaskan status kesepakatan"; halaman saat ini
 * tidak punya kartu info khusus untuk status Sent (hanya untuk Ditolak/Dibatalkan), melainkan
 * badge status + linimasa pada bagian "Status Kesepakatan". Tes memeriksa elemen yang sungguh ada.
 */
class TC_PBI30_007_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauProgresE2E;

    public function test_TC_PBI30_007_kesepakatan_belum_aktif_riwayat_kosong(): void
    {
        $agreement = $this->makeAgreement(AgreementStatus::Sent);
        $umkm = $this->umkmOf($agreement);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $this->bukaDetailUmkmViaMenu($browser, $umkm, $agreement, 'sent')
                ->assertSee('Menunggu Persetujuan')
                ->assertSeeIn('@riwayat-progres', '0 pembaruan')
                ->assertSeeIn('@riwayat-progres', 'Belum ada pembaruan progres.')
                ->assertMissing('@form-progres')
                ->screenshot('TC_PBI30_007_belum_aktif');
        });
    }
}
