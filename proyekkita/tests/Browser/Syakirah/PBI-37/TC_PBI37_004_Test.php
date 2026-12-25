<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SweetCrumbsEvaluationScenario;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_004_Test extends DuskTestCase
{
    use SweetCrumbsEvaluationScenario;
    use UsesDuskTestDatabase;

    public function test_evaluasi_terkunci_saat_kesepakatan_belum_selesai(): void
    {
        $activeStatus = AgreementStatus::cases()[0] ?? AgreementStatus::Completed;
        foreach (AgreementStatus::cases() as $case) {
            if (strtolower($case->value) !== 'completed' && strtolower($case->name) !== 'completed') {
                $activeStatus = $case;
                break;
            }
        }

        $data = $this->createSweetCrumbsEvaluationData(
            status: $activeStatus,
            candidateName: 'Maddie Elordi',
            projectTitle: 'Redesain Katalog Digital & Label Kemasan'
        );

        $this->seedOtherEvaluations($data);

        $umkm = $data['umkm'];
        $agreement = $data['agreement'];

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Evaluasi Kandidat')
                ->assertSee('Maddie Elordi')
                ->assertSee('Evaluasi Lainnya')
                ->assertSee('Nadia Putri Rahma')
                ->assertSee('Rizky Wibowo')
                ->assertSee('Ayu Lestari')
                ->assertPresent('@evaluation-locked-status')
                ->assertMissing('@btn-submit-evaluation');
        });
    }
}