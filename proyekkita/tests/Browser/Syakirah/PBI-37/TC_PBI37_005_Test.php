<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Evaluation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SweetCrumbsEvaluationScenario;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_005_Test extends DuskTestCase
{
    use SweetCrumbsEvaluationScenario;
    use UsesDuskTestDatabase;

    public function test_evaluasi_tampil_readonly_setelah_sudah_dikirim(): void
    {
        $data = $this->createSweetCrumbsEvaluationData(
            status: AgreementStatus::Completed,
            candidateName: 'Maddie Elordi',
            projectTitle: 'Redesain Katalog Digital & Label Kemasan'
        );

        $this->seedOtherEvaluations($data);

        $umkm = $data['umkm'];
        $candidate = $data['candidate'];
        $agreement = $data['agreement'];

        $savedComment = 'Katalog roti dan label kemasan Sweet Crumbs Bakery selesai tepat waktu dan sesuai brief.';

        Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => 5,
            'comment' => $savedComment,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $savedComment) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Evaluasi Kandidat')
                ->assertSee('Maddie Elordi')
                ->assertSee('Evaluasi Lainnya')
                ->assertSee('Nadia Putri Rahma')
                ->assertSee('Rizky Wibowo')
                ->assertSee('Ayu Lestari')
                ->assertPresent('@evaluation-readonly')
                ->assertSee('5 / 5')
                ->assertSee($savedComment)
                ->assertMissing('@btn-submit-evaluation');
        });
    }
}