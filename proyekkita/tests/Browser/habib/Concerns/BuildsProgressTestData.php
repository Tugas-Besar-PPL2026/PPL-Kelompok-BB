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
use App\Models\User;

/**
 * Data uji bersama untuk TC-PBI29-001 s.d. 020 (Test_Case_PBI-29_Kelompok_BB_SI4801.xlsx):
 * satu kesepakatan Aktif "Redesain Katalog Digital & Label Kemasan" antara kandidat Fajar Pratama
 * dan UMKM Kopi Nusantara, siap menerima laporan progres.
 */
trait BuildsProgressTestData
{
    /**
     * phpunit.xml memaksa APP_ENV=dusk (dipakai bersama tes Dusk), sehingga CSRF tidak otomatis
     * dinonaktifkan seperti pada APP_ENV=testing. Dipanggil manual di awal tiap test yang mengirim
     * form tanpa menguji CSRF itu sendiri (lihat TC-PBI29-018 untuk kasus yang menguji CSRF aktif).
     */
    private function disableCsrf(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function makeAgreement(AgreementStatus $status = AgreementStatus::Active): Agreement
    {
        static $n = 0;
        $n++;

        $umkm = User::create(['name' => 'Kopi Nusantara', 'email' => "umkm{$n}@test.id", 'password' => 'password', 'role' => UserRole::Umkm]);
        $umkm->umkmProfile()->create([
            'business_name' => 'Kopi Nusantara', 'description' => 'Usaha demo', 'business_field' => 'Kuliner',
            'contact_phone' => '0812', 'city' => 'Bandung', 'address' => 'Jl. Demo 1',
            'verification_status' => VerificationStatus::Verified,
        ]);
        $category = Category::firstOrCreate(['name' => 'Desain'], ['is_active' => true]);
        $project = $umkm->umkmProfile->projects()->create([
            'category_id' => $category->id, 'title' => 'Redesain Katalog Digital & Label Kemasan', 'description' => 'Deskripsi', 'expected_output' => 'Hasil',
            'application_deadline' => now()->addDays(10)->toDateString(), 'target_completion_date' => now()->addDays(30)->toDateString(),
            'quota' => 1, 'total_compensation' => 1000000, 'status' => ProjectStatus::Published, 'published_at' => now(),
        ]);

        $candidate = User::create(['name' => 'Fajar Pratama', 'email' => "kandidat{$n}@test.id", 'password' => 'password', 'role' => UserRole::Kandidat]);
        $profile = $candidate->candidateProfile()->create([
            'full_name' => 'Fajar Pratama', 'headline' => 'Desainer', 'university' => 'Universitas Demo',
            'major' => 'DKV', 'city' => 'Kota Bandung', 'summary' => 'Ringkasan diri',
        ]);

        $application = Application::create([
            'project_id' => $project->id, 'candidate_profile_id' => $profile->id,
            'message' => 'Saya tertarik.', 'status' => ApplicationStatus::Accepted,
        ]);

        return Agreement::create([
            'application_id' => $application->id, 'scope' => 's', 'deliverables' => 'd', 'deadline' => now()->addDays(5)->toDateString(),
            'total_compensation' => 1000000, 'revision_limit' => 2, 'status' => $status,
        ]);
    }

    /** Kesepakatan Aktif dengan dua laporan terkirim: 20% lalu 45% (progres terbaru = 45%), sesuai precondition TC-002 s.d. TC-020. */
    private function makeAgreementWithTwoReports(): Agreement
    {
        $agreement = $this->makeAgreement();
        $agreement->progressUpdates()->create(['percentage' => 20, 'note' => 'Moodboard dan sketsa awal label selesai, mulai digitalisasi desain di Figma.']);
        $agreement->progressUpdates()->create(['percentage' => 45, 'note' => 'Revisi palet warna label sesuai arahan. Mockup kemasan Arabika Gayo dan Robusta Temanggung selesai.']);

        return $agreement;
    }

    private function candidateOf(Agreement $agreement): User
    {
        return $agreement->application->candidateProfile->user;
    }

    private function umkmOf(Agreement $agreement): User
    {
        return $agreement->application->project->umkmProfile->user;
    }
}
