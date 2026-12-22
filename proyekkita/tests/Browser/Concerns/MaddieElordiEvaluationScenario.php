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

trait MaddieElordiEvaluationScenario
{
    protected function slowPause(Browser $browser, int $seconds = 2): Browser
    {
        return $browser->pause($seconds * 1000);
    }

    /**
     * Kandidat utama yang selalu digunakan: Maddi Elordi.
     *
     * @return array{0: User, 1: CandidateProfile}
     */
    protected function getOrCreateMaddieElordi(): array
    {
        $candidateName = 'Maddi Elordi';

        $user = User::query()->firstOrCreate(
            ['email' => 'maddielo@gmail.com'],
            [
                'name' => $candidateName,
                'password' => bcrypt('password123'),
                'role' => 'kandidat',
            ]
        );

        if ($user->name !== $candidateName) {
            $user->forceFill(['name' => $candidateName])->save();
        }

        $profile = CandidateProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => $candidateName,
                'headline' => 'Mahasiswa Sistem Informasi & Digital Marketing',
                'university' => 'Telkom University',
                'major' => 'Sistem Informasi',
                'city' => 'Bandung',
                'summary' => 'Profil kandidat Maddi Elordi untuk pengujian PBI-38.',
            ]
        );

        if ($profile->full_name !== $candidateName) {
            $profile->forceFill(['full_name' => $candidateName])->save();
        }

        return [$user, $profile];
    }

    /**
     * Menyiapkan kesepakatan untuk Maddi Elordi dengan detail sesuai skenario PBI-38.
     *
     * @return array{0: User, 1: Agreement}
     */
    protected function buildMaddieAgreement(
        string $agreementStatus,
        string $umkmName = 'Sweet Crumbs Bakery',
        string $projectTitle = 'Redesain Katalog Digital & Label Kemasan'
    ): array {
        [$candidateUser, $candidateProfile] = $this->getOrCreateMaddieElordi();

        $umkmUser = User::query()->firstOrCreate(
            ['email' => 'umkm.sweetcrumbs@proyekkita.test'],
            [
                'name' => 'Rina Kartika',
                'password' => bcrypt('password123'),
                'role' => 'umkm',
            ]
        );

        $umkmProfile = UmkmProfile::query()->firstOrCreate(
            ['business_name' => $umkmName],
            [
                'user_id' => $umkmUser->id,
                'business_field' => 'Kuliner & Minuman',
                'description' => "Profil UMKM {$umkmName} untuk pengujian PBI-38.",
                'contact_phone' => '081234567890',
                'city' => 'Bandung',
                'address' => 'Jl. Cihampelas No. 112, Bandung',
                'verification_status' => 'verified',
                'verified_at' => now(),
            ]
        );

        if ((int) $umkmProfile->user_id !== (int) $umkmUser->id) {
            $umkmProfile->forceFill(['user_id' => $umkmUser->id])->save();
        }

        $category = Category::query()->firstOrCreate(
            ['name' => 'Desain & Konten']
        );

        $publishedStatus = defined(ProjectStatus::class.'::Published')
            ? ProjectStatus::Published->value
            : (ProjectStatus::cases()[0]->value ?? 'published');

        $project = Project::query()->create([
            'umkm_profile_id' => $umkmProfile->id,
            'category_id' => $category->id,
            'title' => $projectTitle,
            'description' => 'Pembuatan katalog digital dan label kemasan produk UMKM.',
            'expected_output' => 'Katalog digital dan desain label kemasan',
            'application_deadline' => now()->addDays(7)->toDateString(),
            'target_completion_date' => now()->addDays(14)->toDateString(),
            'quota' => 1,
            'total_compensation' => 1500000,
            'status' => $publishedStatus,
            'published_at' => now(),
        ]);

        $application = Application::query()->create([
            'project_id' => $project->id,
            'candidate_profile_id' => $candidateProfile->id,
            'message' => 'Siap mengerjakan proyek sampai selesai.',
            'status' => 'accepted',
            'selection_note' => 'Terpilih untuk pengujian PBI-38.',
            'created_at' => now(),
        ]);

        $agreement = Agreement::query()->create([
            'application_id' => $application->id,
            'scope' => 'Penyusunan katalog digital dan label kemasan.',
            'deliverables' => 'File katalog + desain label',
            'deadline' => now()->addDays(10)->toDateString(),
            'total_compensation' => 1500000,
            'revision_limit' => 2,
            'status' => $agreementStatus,
            'sent_at' => now()->subDays(5),
            'approved_at' => now()->subDays(4),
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