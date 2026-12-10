<?php

namespace Tests\Concerns;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;

trait CreatesAgreementData
{
    protected function createAgreement(
        User $umkm,
        User $candidate,
        AgreementStatus $status = AgreementStatus::Completed
    ): Agreement {
        $umkmProfile = UmkmProfile::firstOrCreate(
            ['user_id' => $umkm->id],
            [
                'business_name'  => 'UMKM Uji Evaluasi',
                'business_field' => 'Kuliner',
                'contact_phone'  => '081234567890',
                'city'           => 'Bandung',
                'description'    => 'Deskripsi profil UMKM untuk pengujian evaluasi kandidat',
                'address'        => 'Jl. Telekomunikasi No. 1, Bandung',
            ]
        );

        $category = Category::firstOrCreate(['name' => 'Desain']);

        $project = Project::create([
            'umkm_profile_id'        => $umkmProfile->id,
            'category_id'            => $category->id,
            'title'                  => 'Proyek Uji Evaluasi',
            'description'            => 'Deskripsi proyek uji',
            'expected_output'        => 'Hasil pekerjaan final',
            'application_deadline'   => now()->addDays(7)->toDateString(),
            'target_completion_date' => now()->addDays(14)->toDateString(),
            'quota'                  => 1,
            'total_compensation'     => 500000,
            'status'                 => ProjectStatus::Published,
            'published_at'           => now(),
        ]);

        $candidateProfile = CandidateProfile::firstOrCreate(
            ['user_id' => $candidate->id],
            [
                'full_name'  => 'Kandidat Uji Evaluasi',
                'headline'   => 'Mahasiswa Desain Grafis',
                'university' => 'Telkom University',
                'major'      => 'Desain Komunikasi Visual',
                'summary'    => 'Ringkasan profil kandidat untuk pengujian evaluasi',
                'city'       => 'Bandung',
            ]
        );

        $application = Application::create([
            'project_id'           => $project->id,
            'candidate_profile_id' => $candidateProfile->id,
            'message'              => 'Saya tertarik mengerjakan proyek ini.',
            'status'               => ApplicationStatus::Accepted,
        ]);

        return Agreement::create([
            'application_id'     => $application->id,
            'scope'              => 'Ruang lingkup pekerjaan uji',
            'deliverables'       => 'Hasil pekerjaan final',
            'deadline'           => now()->addDays(7)->toDateString(),
            'total_compensation' => 500000,
            'revision_limit'     => 2,
            'status'             => $status,
        ]);
    }
}