<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SweetCrumbsEvaluationScenario;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_002_Test extends DuskTestCase
{
    use SweetCrumbsEvaluationScenario;
    use UsesDuskTestDatabase;

    public function test_evaluasi_kandidat_berhasil_tanpa_komentar(): void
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

        $rating = 4;

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $rating) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertSee('ProyekKita')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('Terverifikasi')
                ->assertSee('Evaluasi Kandidat')
                ->assertSee('Kesepakatan selesai')
                ->assertSee('Maddie Elordi')
                ->assertSee('Redesain Katalog Digital & Label Kemasan')
                ->assertSee('Selesai')
                ->assertSee('Evaluasi Kinerja Kandidat')
                ->assertSee('Evaluasi Lainnya')
                ->assertSee('Nadia Putri Rahma')
                ->assertSee('Rizky Wibowo')
                ->assertSee('Ayu Lestari')
                ->assertSee('Opsional, ditampilkan bersama rating.')
                ->pause(300)
                ->select('@input-rating', (string) $rating)
                ->clear('@input-comment')
                ->pause(300)
                ->click('@btn-submit-evaluation')
                ->pause(400);

            if ($browser->element('[dusk="alert-error"]') !== null) {
                $errorText = trim($browser->text('[dusk="alert-error"]'));
                $this->fail("Submit tanpa komentar ditolak dengan alert-error: {$errorText}");
            }

            $browser->waitFor('@alert-success')
                ->assertSee('Evaluasi kandidat berhasil dikirim.')
                ->assertPresent('@evaluation-readonly')
                ->assertSee("{$rating} / 5");
        });

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => $rating,
        ]);
    }
}