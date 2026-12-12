<?php

namespace Tests\Browser\Syakirah\PBI38;

use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MaddieElordiEvaluationScenario;
use Tests\DuskTestCase;

class TC_PBI38_004_Test extends DuskTestCase
{
    use DatabaseTruncation, MaddieElordiEvaluationScenario;

    public function test_candidate_cannot_evaluate_agreement_before_it_is_completed(): void
    {
        $this->browse(function (Browser $browser) {
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->incompleteAgreementStatus(),
                'Kopi Nusantara',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $browser->loginAs($candidateUser)
                ->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $this->slowPause($browser, 2)
                ->assertPathIs('/kandidat/evaluasi')
                ->assertDontSee('Kirim Evaluasi');

            $this->slowPause($browser, 2);
            $this->assertSame(0, Evaluation::query()->count());
        });
    }

    public function test_candidate_cannot_evaluate_another_candidates_completed_agreement(): void
    {
        $this->browse(function (Browser $browser) {
            [$maddieUser] = $this->getOrCreateMaddieElordi();

            $otherCandidate = User::factory()->create(['role' => 'kandidat']);
            $otherProfile = CandidateProfile::query()->create([
                'user_id' => $otherCandidate->id,
                'full_name' => 'Pemilik Kesepakatan Lain',
                'headline' => 'Desainer Grafis',
                'university' => 'Telkom University',
                'major' => 'DKV',
                'city' => 'Bandung',
                'summary' => 'Data pembanding kepemilikan kesepakatan.',
            ]);

            $umkmUser = User::factory()->create(['role' => 'umkm']);
            $umkmProfile = UmkmProfile::query()->create([
                'user_id' => $umkmUser->id,
                'business_name' => 'Kopi Nusantara',
                'business_field' => 'Kuliner & Minuman',
                'description' => 'Profil UMKM uji coba.',
                'contact_phone' => '081234567890',
                'city' => 'Bandung',
                'address' => 'Jl. Cihampelas No. 112, Bandung',
            ]);

            $category = Category::query()->firstOrCreate(['name' => 'Desain & Konten']);
            $project = Project::query()->create([
                'umkm_profile_id' => $umkmProfile->id,
                'category_id' => $category->id,
                'title' => 'Proyek Milik Kandidat Lain',
                'description' => 'Deskripsi proyek.',
                'expected_output' => 'Output proyek.',
                'application_deadline' => now()->addDays(7)->toDateString(),
                'target_completion_date' => now()->addDays(14)->toDateString(),
                'quota' => 1,
                'total_compensation' => 1000000,
                'status' => 'published',
            ]);

            $application = Application::query()->create([
                'project_id' => $project->id,
                'candidate_profile_id' => $otherProfile->id,
                'message' => 'Lamaran.',
            ]);

            $otherAgreement = Agreement::query()->create([
                'application_id' => $application->id,
                'total_compensation' => 1000000,
                'status' => $this->completedAgreementStatus(),
            ]);

            $browser->loginAs($maddieUser)
                ->visit("/kandidat/kesepakatan/{$otherAgreement->id}/evaluasi");

            $this->slowPause($browser, 2)
                ->assertPathIs('/kandidat/evaluasi')
                ->assertDontSee('Kirim Evaluasi');

            $this->slowPause($browser, 2);
            $this->assertSame(0, Evaluation::query()->count());
        });
    }
}