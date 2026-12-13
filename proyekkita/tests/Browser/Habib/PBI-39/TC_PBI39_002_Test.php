<?php

namespace Tests\Browser\habib\PBI39;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MemantauRiwayatE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI39-002 (Dusk): Pengecekan filter status kesepakatan.
 * Kesepakatan Draf, Menunggu Persetujuan, Ditolak, atau Dibatalkan tidak tampil di riwayat.
 * [Acceptance Criteria] AC-39.1 (BR-39-03).
 */
class TC_PBI39_002_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MemantauRiwayatE2E;

    public function test_TC_PBI39_002_hanya_selesai_yang_tampil(): void
    {
        $candidate = $this->makeCandidate();
        $umkm = $this->makeUmkm();

        $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Draft, 'Proyek Draf');
        $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Sent, 'Proyek Menunggu Persetujuan');
        $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Rejected, 'Proyek Ditolak');
        $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Cancelled, 'Proyek Dibatalkan');
        $this->makeCompletedAgreement($candidate, $umkm, 'Proyek Selesai Satu-satunya', '2026-01-01 09:00:00', '2026-02-01');

        $this->browse(function (Browser $browser) use ($candidate) {
            $this->bukaRiwayatViaMenu($browser, $candidate)
                ->assertSee('Proyek Selesai Satu-satunya')
                ->assertDontSee('Proyek Draf')
                ->assertDontSee('Proyek Menunggu Persetujuan')
                ->assertDontSee('Proyek Ditolak')
                ->assertDontSee('Proyek Dibatalkan')
                ->assertSeeIn('@nilai-proyek-selesai', '1')
                ->assertSeeIn('@tab-proyek', '1')
                ->screenshot('TC_PBI39_002_filter_status');
        });
    }
}
