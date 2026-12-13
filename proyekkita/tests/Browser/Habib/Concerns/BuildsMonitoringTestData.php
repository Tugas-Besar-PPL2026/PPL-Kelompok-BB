<?php

namespace Tests\Browser\habib\Concerns;

use App\Enums\AgreementStatus;
use App\Enums\UserRole;
use App\Models\Agreement;
use App\Models\User;

/**
 * Data uji tambahan untuk TC-PBI30-001 s.d. 010 (Test_Case_ProyekKita_PBI30.xlsx):
 * UMKM Kopi Nusantara memantau riwayat progres kandidat Fajar Pratama pada kesepakatan
 * KSP-2026-018. Dipasangkan dengan BuildsProgressTestData (makeAgreement, candidateOf, umkmOf).
 */
trait BuildsMonitoringTestData
{
    use BuildsProgressTestData;

    /** Kesepakatan Aktif dengan tiga laporan: 20%, 45%, lalu 70% (progres terbaru = 70%), sesuai precondition TC-001 s.d. TC-003, 008, 010. */
    private function makeAgreementWithThreeReports(): Agreement
    {
        $agreement = $this->makeAgreementWithTwoReports();
        $agreement->progressUpdates()->create(['percentage' => 70, 'note' => 'Desain label 3 SKU final. Mulai menyusun katalog PDF halaman 1-5 dengan foto produk dari UMKM.']);

        return $agreement;
    }

    /** Kesepakatan Aktif dengan $count laporan progres naik bertahap, untuk TC-005 (paginasi). */
    private function makeAgreementWithManyReports(int $count): Agreement
    {
        $agreement = $this->makeAgreement();

        $percentage = 0;
        for ($i = 1; $i <= $count; $i++) {
            $percentage = min(100, $percentage + 5);
            $agreement->progressUpdates()->create(['percentage' => $percentage, 'note' => "Pembaruan ke-{$i}."]);
        }

        return $agreement;
    }

    /** UMKM lain (bukan pemilik proyek), untuk TC-010 (pengecekan kepemilikan). */
    private function makeOtherUmkm(): User
    {
        return User::create(['name' => 'UMKM Lain', 'email' => 'umkm-lain@test.id', 'password' => 'password', 'role' => UserRole::Umkm]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }
}
