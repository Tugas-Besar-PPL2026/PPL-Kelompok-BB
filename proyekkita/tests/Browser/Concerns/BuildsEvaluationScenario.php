<?php

namespace Tests\Browser\Concerns;

use App\Enums\AgreementStatus;
use App\Enums\ProjectStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Laravel\Dusk\Browser;

trait BuildsEvaluationScenario
{
    protected function slowPause(Browser $browser, int $seconds = 2): Browser
    {
        return $browser->pause($seconds * 1000);
    }

    protected function createCandidateUser(string $fullName = 'Kandidat Uji Coba'): User
    {
        $user = User::factory()->create([
            'role' => 'kandidat',
        ]);

        CandidateProfile::query()->create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'headline' => 'UI/UX Designer & Frontend Developer',
            'university' => 'Universitas Contoh',
            'major' => 'Sistem Informasi',
            'city' => 'Bogor',
            'summary' => 'Ringkasan profil kandidat untuk pengujian evaluasi UMKM.',
        ]);

        return $user;
    }

    /**
     * @return array{0: User, 1: Agreement}
     */
    protected function buildCompletedAgreement(): array
    {
        return $this->buildAgreement($this->completedAgreementStatus());
    }

    /**
     * @return array{0: User, 1: Agreement}
     */
    protected function buildAgreement(string $agreementStatus): array
    {
        $candidateUser = $this->createCandidateUser();
        $candidateProfile = CandidateProfile::query()
            ->where('user_id', $candidateUser->id)
            ->firstOrFail();

        $umkmUser = User::factory()->create([
            'role' => 'umkm',
        ]);

        $umkmProfile = UmkmProfile::query()->create([
            'user_id' => $umkmUser->id,
            'business_name' => 'UMKM Uji Coba',
            'business_field' => 'Kuliner & F&B',
            'description' => 'Deskripsi singkat UMKM uji coba untuk evaluasi.',
            'contact_phone' => '081234567890',
            'city' => 'Bogor',
            'address' => 'Jl. Contoh No. 1, Bogor',
        ]);

        $category = Category::query()->create([
            'name' => 'Desain',
        ]);

        $projectStatus = defined(ProjectStatus::class.'::Published')
            ? ProjectStatus::Published->value
            : (ProjectStatus::cases()[0]->value ?? 'draft');

        $project = Project::query()->create([
            'umkm_profile_id' => $umkmProfile->id,
            'category_id' => $category->id,
            'title' => 'Redesain Katalog Digital',
            'description' => 'Deskripsi proyek redesain katalog digital UMKM.',
            'expected_output' => 'Katalog digital dalam format PDF dan Figma.',
            'application_deadline' => now()->addDays(7)->toDateString(),
            'target_completion_date' => now()->addDays(30)->toDateString(),
            'quota' => 1,
            'total_compensation' => 1500000,
            'status' => $projectStatus,
        ]);

        $application = Application::query()->create([
            'project_id' => $project->id,
            'candidate_profile_id' => $candidateProfile->id,
            'message' => 'Saya tertarik mengerjakan proyek ini.',
        ]);

        $agreement = Agreement::query()->create([
            'application_id' => $application->id,
            'total_compensation' => 1500000,
            'status' => $agreementStatus,
        ]);

        return [$candidateUser, $agreement];
    }

    protected function completedAgreementStatus(): string
    {
        return defined(AgreementStatus::class.'::Completed')
            ? AgreementStatus::Completed->value
            : 'completed';
    }

    protected function incompleteAgreementStatus(): string
    {
        return defined(AgreementStatus::class.'::Active')
            ? AgreementStatus::Active->value
            : 'active';
    }
}