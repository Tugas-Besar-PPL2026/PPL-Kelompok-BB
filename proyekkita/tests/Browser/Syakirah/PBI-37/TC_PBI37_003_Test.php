<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_003_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_pencegahan_evaluasi_ganda_oleh_umkm(): void
    {
        $umkm = User::factory()->create(['role' => 'umkm']);
        $candidate = User::factory()->create(['role' => 'kandidat']);

        $agreement = $this->createAgreement($umkm, $candidate, AgreementStatus::Completed);

        $initialComment = 'Kinerja sangat memuaskan untuk proyek Sweet Crumbs Bakery.';
        Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => 5,
            'comment' => $initialComment,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $initialComment) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertPresent('@evaluation-readonly')
                ->assertSee('5 / 5')
                ->assertSee($initialComment)
                ->assertMissing('@btn-submit-evaluation');
        });

        $this->assertSame(
            1,
            Evaluation::where('agreement_id', $agreement->id)
                ->where('reviewer_id', $umkm->id)
                ->count()
        );

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => 5,
            'comment' => $initialComment,
        ]);
    }

    private function createAgreement(User $umkm, User $candidate, AgreementStatus $status): Agreement
    {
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
            'title' => 'Redesain Katalog Digital & Label Kemasan Sweet Crumbs Bakery',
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
                'full_name' => $candidate->name,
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

        return Agreement::create([
            'application_id' => $application->id,
            'scope' => 'Redesain katalog produk dan label kemasan Sweet Crumbs Bakery',
            'deliverables' => 'File katalog dan label kemasan final',
            'deadline' => now()->addDays(7)->toDateString(),
            'total_compensation' => 750000,
            'revision_limit' => 2,
            'status' => $status,
        ]);
    }
}