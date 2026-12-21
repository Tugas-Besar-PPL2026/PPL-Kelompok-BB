<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SweetCrumbsEvaluationScenario;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_003_Test extends DuskTestCase
{
    use SweetCrumbsEvaluationScenario;
    use UsesDuskTestDatabase;

    public function test_gagal_kirim_evaluasi_jika_rating_kosong(): void
    {
        $data = $this->createSweetCrumbsEvaluationData(
            status: AgreementStatus::Completed,
            candidateName: 'Maddie Elordi',
            projectTitle: 'Redesain Katalog Digital & Label Kemasan'
        );

        $umkm = $data['umkm'];
        $agreement = $data['agreement'];

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Evaluasi Kandidat')
                ->assertSee('Maddie Elordi')
                ->pause(300)
                ->select('@input-rating', '')
                ->type('@input-comment', 'Mencoba kirim evaluasi tanpa memilih rating.')
                ->pause(300)
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-error');
        });

        $this->assertDatabaseMissing('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
        ]);
    }
}