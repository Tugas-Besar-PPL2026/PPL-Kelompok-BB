<?php

namespace Tests\Browser\habib\Concerns;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\Category;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\User;

/**
 * Data uji untuk TC-PBI39-001 s.d. 010 (Test_Case_ProyekKita_PBI39.xlsx):
 * kandidat Fajar Pratama melihat Riwayat Pengalaman Kerja (proyek Selesai) dan evaluasi yang ia berikan.
 */
trait BuildsHistoryTestData
{
    private function makeCandidate(string $name = 'Fajar Pratama'): User
    {
        static $n = 0;
        $n++;

        $candidate = User::create([
            'name' => $name, 'email' => "kandidat-riwayat{$n}@test.id", 'password' => 'password', 'role' => UserRole::Kandidat,
        ]);
        $candidate->candidateProfile()->create([
            'full_name' => $name, 'headline' => 'Desainer', 'university' => 'Universitas Demo',
            'major' => 'DKV', 'city' => 'Kota Bandung', 'summary' => 'Ringkasan diri',
        ]);

        return $candidate;
    }

    private function makeUmkm(string $businessName = 'Kopi Nusantara'): User
    {
        static $n = 0;
        $n++;

        $umkm = User::create([
            'name' => 'Admin '.$businessName, 'email' => "umkm-riwayat{$n}@test.id", 'password' => 'password', 'role' => UserRole::Umkm,
        ]);
        $umkm->umkmProfile()->create([
            'business_name' => $businessName, 'description' => 'UMKM demo.', 'business_field' => 'Kuliner',
            'contact_phone' => '0812', 'city' => 'Bandung', 'address' => 'Jl. Demo 1',
            'verification_status' => VerificationStatus::Verified,
        ]);

        return $umkm;
    }

    /** Kesepakatan dengan status $status milik $candidate ke $umkm. Selesai butuh approved_at+deadline untuk tampil urut & periode. */
    private function makeAgreementWithStatus(User $candidate, User $umkm, AgreementStatus $status, string $title, ?string $approvedAt = null, ?string $deadline = null): Agreement
    {
        $category = Category::firstOrCreate(['name' => 'Desain'], ['is_active' => true]);
        $project = Project::create([
            'umkm_profile_id' => $umkm->umkmProfile->id, 'category_id' => $category->id, 'title' => $title,
            'description' => 'Deskripsi', 'expected_output' => 'Hasil', 'application_deadline' => now()->addDays(10)->toDateString(),
            'target_completion_date' => now()->addDays(30)->toDateString(), 'quota' => 1, 'total_compensation' => 1000000,
            'status' => ProjectStatus::Closed, 'published_at' => now(),
        ]);

        $application = Application::create([
            'project_id' => $project->id, 'candidate_profile_id' => $candidate->candidateProfile->id,
            'message' => 'Saya tertarik.', 'status' => ApplicationStatus::Accepted,
        ]);

        return Agreement::create([
            'application_id' => $application->id, 'scope' => 'Lingkup', 'deliverables' => 'Hasil kerja',
            'deadline' => $deadline ?? now()->addDays(5)->toDateString(), 'total_compensation' => 1000000,
            'revision_limit' => 2, 'status' => $status, 'approved_at' => $approvedAt,
        ]);
    }

    private function makeCompletedAgreement(User $candidate, User $umkm, string $title, string $approvedAt, string $deadline): Agreement
    {
        return $this->makeAgreementWithStatus($candidate, $umkm, AgreementStatus::Completed, $title, $approvedAt, $deadline);
    }

    /** UMKM menilai kandidat (tampil di tab "Riwayat Proyek"). */
    private function rateByUmkm(Agreement $agreement, User $umkm, User $candidate, int $rating, ?string $comment = null): Evaluation
    {
        return Evaluation::create([
            'agreement_id' => $agreement->id, 'reviewer_id' => $umkm->id, 'reviewee_id' => $candidate->id,
            'rating' => $rating, 'comment' => $comment,
        ]);
    }

    /** Kandidat menilai UMKM (tampil di tab "Evaluasi yang Saya Berikan"). */
    private function rateByCandidate(Agreement $agreement, User $candidate, User $umkm, int $rating, ?string $comment = null): Evaluation
    {
        return Evaluation::create([
            'agreement_id' => $agreement->id, 'reviewer_id' => $candidate->id, 'reviewee_id' => $umkm->id,
            'rating' => $rating, 'comment' => $comment,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }
}
