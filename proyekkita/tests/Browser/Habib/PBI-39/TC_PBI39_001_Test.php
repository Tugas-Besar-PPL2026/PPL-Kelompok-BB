<?php

namespace Tests\Browser\habib\PBI39;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-001 (Dusk): Pengecekan daftar proyek selesai.
 * Daftar hanya memuat kesepakatan Selesai milik kandidat, terbaru di atas, lengkap dengan
 * judul proyek, kategori, nama UMKM, kode KSP, dan periode. Kesepakatan Aktif tidak tampil.
 * [Acceptance Criteria] AC-39.1 (BR-39-03, BR-39-05, BR-39-06).
 */
class TC_PBI39_001_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_001_daftar_proyek_selesai_terbaru_di_atas(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();

        $lama = $this->makeCompletedAgreement($candidate, $umkm, 'Desain Katalog Lama', '2026-01-05 09:00:00', '2026-02-01');
        $this->rateByUmkm($lama, $umkm, $candidate, 5);

        $baru = $this->makeCompletedAgreement($candidate, $umkm, 'Desain Label Baru', '2026-03-10 09:00:00', '2026-04-01');

        $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Active, 'Proyek Aktif Berjalan');

        $this->browse(function (Browser $browser) use ($candidate, $baru, $lama) {
            $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertDontSee('Proyek Aktif Berjalan')
                ->assertSee('Desain Label Baru')
                ->assertSee('Desain Katalog Lama')
                ->assertSeeIn('@pengalaman-1', 'Desain Label Baru')
                ->assertSeeIn('@pengalaman-2', 'Desain Katalog Lama')
                ->assertSeeIn('@info-pengalaman-1', 'Kopi Nusantara')
                ->assertVisible('@kode-pengalaman-1')
                ->screenshot('TC_PBI39_001_daftar_riwayat');
        });
    }
}
