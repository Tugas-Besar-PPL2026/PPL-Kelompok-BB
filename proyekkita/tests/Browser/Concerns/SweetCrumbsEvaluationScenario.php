<?php

namespace Tests\Browser\Concerns;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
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

        $umkmProfileAttributes = [
            'business_name' => 'Sweet Crumbs Bakery',
            'business_field' => 'Kuliner & Minuman',
            'contact_phone' => '081234567890',
            'city' => 'Bandung',
            'description' => 'Sweet Crumbs Bakery merupakan usaha yang bergerak di bidang kuliner dengan menyediakan berbagai jenis roti, kue, dan pastry dengan bahan berkualitas serta harga terjangkau.',
            'address' => 'Jl. Buah Batu No. 125, Bandung, Jawa Barat.',
        ];

        $profileTable = (new UmkmProfile())->getTable();

        if (Schema::hasColumn($profileTable, 'verification_status')) {
            $umkmProfileAttributes['verification_status'] = 'verified';
        } elseif (Schema::hasColumn($profileTable, 'status')) {
            $umkmProfileAttributes['status'] = 'verified';
        }

        if (Schema::hasColumn($profileTable, 'is_verified')) {
            $umkmProfileAttributes['is_verified'] = true;
        }

        if (Schema::hasColumn($profileTable, 'verified_at')) {
            $umkmProfileAttributes['verified_at'] = now();
        }

        $umkmProfile = UmkmProfile::firstOrCreate(
            ['user_id' => $umkm->id],
            $umkmProfileAttributes
        );

        // Jika record sudah ada sebelumnya tapi belum berstatus terverifikasi, sinkronkan.
        $updates = [];
        if (Schema::hasColumn($profileTable, 'verification_status') && $umkmProfile->verification_status !== 'verified') {
            $updates['verification_status'] = 'verified';
        } elseif (Schema::hasColumn($profileTable, 'status') && $umkmProfile->status !== 'verified') {
            $updates['status'] = 'verified';
        }
        if (Schema::hasColumn($profileTable, 'is_verified') && ! $umkmProfile->is_verified) {
            $updates['is_verified'] = true;
        }
        if (Schema::hasColumn($profileTable, 'verified_at') && $umkmProfile->verified_at === null) {
            $updates['verified_at'] = now();
        }
        if ($updates !== []) {
            $umkmProfile->update($updates);
        }

        $category = Category::firstOrCreate(['name' => 'Desain & Branding Kuliner']);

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

    /**
     * Menambah kesepakatan pembanding untuk panel "Evaluasi Lainnya" di test yang butuh tampilan penuh.
     */
    protected function seedOtherEvaluations(array $data, array $items = []): array
    {
        /** @var User $umkm */
        $umkm = $data['umkm'];
        /** @var UmkmProfile $umkmProfile */
        $umkmProfile = $data['umkmProfile'];
        /** @var Project $baseProject */
        $baseProject = $data['project'];

        $defaultItems = [
            [
                'candidate' => 'Nadia Putri Rahma',
                'project' => 'Redesain Katalog Digital & Label Kemasan',
                'status' => AgreementStatus::Completed,
                'rating' => null,
                'comment' => null,
            ],
            [
                'candidate' => 'Rizky Wibowo',
                'project' => 'Survei Kepuasan Pelanggan',
                'status' => AgreementStatus::Completed,
                'rating' => 5,
                'comment' => 'Laporan survei rapi dan tepat waktu.',
            ],
            [
                'candidate' => 'Ayu Lestari',
                'project' => 'Survei Kepuasan Pelanggan',
                'status' => AgreementStatus::Completed,
                'rating' => 4,
                'comment' => 'Eksekusi baik dan komunikatif.',
            ],
        ];

        $rows = $items !== [] ? $items : $defaultItems;
        $created = [];

        foreach ($rows as $row) {
            $name = $row['candidate'];
            $title = $row['project'];
            $status = $row['status'] ?? AgreementStatus::Completed;
            $rating = $row['rating'] ?? null;

            $candUser = User::factory()->create([
                'name' => $name,
                'role' => 'kandidat',
            ]);

            $candProfile = CandidateProfile::create([
                'user_id' => $candUser->id,
                'full_name' => $name,
                'headline' => 'Kontributor Proyek UMKM',
                'university' => 'Telkom University',
                'major' => 'Sistem Informasi',
                'summary' => 'Profil kandidat pembanding untuk pengujian evaluasi.',
                'bio' => 'Profil kandidat pembanding.',
                'city' => 'Bandung',
                'phone' => '0812' . random_int(10000000, 99999999),
            ]);

            $categoryId = $baseProject->category_id
                ?? Category::firstOrCreate(['name' => $title])->id;

            $project = Project::create([
                'umkm_profile_id' => $umkmProfile->id,
                'category_id' => $categoryId,
                'title' => $title,
                'description' => $baseProject->description,
                'expected_output' => $baseProject->expected_output,
                'application_deadline' => now()->addDays(3)->toDateString(),
                'target_completion_date' => now()->addDays(7)->toDateString(),
                'deadline' => now()->addDays(7)->toDateString(),
                'quota' => 1,
                'total_compensation' => 500000,
            ]);

            $application = Application::create([
                'project_id' => $project->id,
                'candidate_profile_id' => $candProfile->id,
                'candidate_user_id' => $candUser->id,
                'message' => 'Pengajuan proyek pembanding.',
                'status' => 'accepted',
            ]);

            $agreement = Agreement::create([
                'application_id' => $application->id,
                'scope' => $title,
                'deliverables' => 'Deliverable pembanding',
                'deadline' => now()->addDays(7)->toDateString(),
                'total_compensation' => 500000,
                'revision_limit' => 2,
                'status' => $status,
            ]);

            if ($rating !== null && class_exists(Evaluation::class)) {
                Evaluation::create([
                    'agreement_id' => $agreement->id,
                    'reviewer_id' => $umkm->id,
                    'reviewee_id' => $candUser->id,
                    'rating' => (int) $rating,
                    'comment' => $row['comment'] ?? '',
                ]);
            }

            $created[] = $agreement;
        }

        return $created;
    }
}