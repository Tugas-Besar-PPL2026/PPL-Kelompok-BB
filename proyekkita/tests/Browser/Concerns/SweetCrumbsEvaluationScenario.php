<?php

namespace Tests\Browser\Concerns;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Laravel\Dusk\Browser;

trait SweetCrumbsEvaluationScenario
{
    /**
     * Jeda antar aksi Dusk dalam milidetik.
     * Ubah lewat env DUSK_SLOW_PAUSE_MS (contoh: 500 saat demo, 0 untuk ngebut).
     */
    protected int $slowPauseMs = 250;

    protected function resolveSlowPauseMs(): int
    {
        $envDelay = env('DUSK_SLOW_PAUSE_MS');

        if ($envDelay !== null && $envDelay !== '') {
            return max(0, (int) $envDelay);
        }

        return max(0, $this->slowPauseMs);
    }

    protected function slowPause(Browser $browser, ?int $milliseconds = null): Browser
    {
        $delay = $milliseconds !== null ? max(0, $milliseconds) : $this->resolveSlowPauseMs();

        if ($delay > 0) {
            $browser->pause($delay);
        }

        return $browser;
    }

    protected function createSweetCrumbsEvaluationData(
        AgreementStatus $status = AgreementStatus::Completed,
        string $candidateName = 'Maddie Elordi',
        string $projectTitle = 'Redesain Katalog Digital & Label Kemasan Sweet Crumbs Bakery'
    ): array {
        $umkm = User::factory()->create([
            'name' => 'Sweet Crumbs Bakery',
            'role' => 'umkm',
        ]);

        $candidate = User::factory()->create([
            'name' => $candidateName,
            'role' => 'kandidat',
        ]);

        $umkmProfile = UmkmProfile::firstOrCreate(
            ['user_id' => $umkm->id],
            [
                'business_name' => 'Sweet Crumbs Bakery',
                'business_field' => 'Kuliner & Minuman',
                'contact_phone' => '081234567890',
                'city' => 'Bandung',
                'description' => 'Sweet Crumbs Bakery merupakan usaha yang bergerak di bidang kuliner dengan menyediakan berbagai jenis roti, kue, dan pastry dengan bahan berkualitas serta harga terjangkau.',
                'address' => 'Jl. Buah Batu No. 125, Bandung, Jawa Barat.',
            ]
        );

        $category = Category::firstOrCreate(
            ['name' => 'Desain & Branding Kuliner'],
            ['slug' => 'desain-branding-kuliner']
        );

        $project = Project::create([
            'umkm_profile_id' => $umkmProfile->id,
            'category_id' => $category->id,
            'title' => $projectTitle,
            'description' => 'Pembuatan katalog produk roti, kue, dan pastry serta label kemasan untuk Sweet Crumbs Bakery.',
            'expected_output' => 'Katalog digital dan file desain label kemasan siap cetak',
            'application_deadline' => now()->addDays(3)->toDateString(),
            'target_completion_date' => now()->addDays(7)->toDateString(),
            'deadline' => now()->addDays(7)->toDateString(),
            'quota' => 1,
            'total_compensation' => 750000,
        ]);

        $candidateProfile = CandidateProfile::firstOrCreate(
            ['user_id' => $candidate->id],
            [
                'full_name' => $candidateName,
                'headline' => 'Desainer Grafis & Konten Kuliner',
                'university' => 'Telkom University',
                'major' => 'Sistem Informasi',
                'summary' => 'Berpengalaman membuat katalog produk dan label kemasan untuk UMKM kuliner seperti Sweet Crumbs Bakery.',
                'bio' => 'Berpengalaman membuat katalog produk dan label kemasan UMKM kuliner.',
                'city' => 'Bandung',
                'phone' => '081298765432',
            ]
        );

        $application = Application::create([
            'project_id' => $project->id,
            'candidate_profile_id' => $candidateProfile->id,
            'candidate_user_id' => $candidate->id,
            'message' => 'Saya tertarik mengerjakan katalog digital dan label kemasan untuk Sweet Crumbs Bakery.',
            'status' => 'accepted',
        ]);

        $agreement = Agreement::create([
            'application_id' => $application->id,
            'scope' => 'Redesain katalog produk dan label kemasan Sweet Crumbs Bakery',
            'deliverables' => 'File katalog dan label kemasan final',
            'deadline' => now()->addDays(7)->toDateString(),
            'total_compensation' => 750000,
            'revision_limit' => 2,
            'status' => $status,
        ]);

        return [
            'umkm' => $umkm,
            'umkmProfile' => $umkmProfile,
            'candidate' => $candidate,
            'candidateProfile' => $candidateProfile,
            'project' => $project,
            'application' => $application,
            'agreement' => $agreement,
        ];
    }
}