<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SweetCrumbsEvaluationScenario;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_001_Test extends DuskTestCase
{
    use SweetCrumbsEvaluationScenario;
    use UsesDuskTestDatabase;

    public function test_evaluasi_kandidat_berhasil_saat_kesepakatan_selesai(): void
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

        $rating = 5;
        $comment = 'Desain katalog roti dan label kemasan Sweet Crumbs Bakery rapi dan siap cetak.';

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $rating, $comment) {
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
                ->pause(300)
                ->select('@input-rating', (string) $rating)
                ->pause(300)
                ->type('@input-comment', $comment)
                ->pause(300)
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-success')
                ->assertSee('Evaluasi kandidat berhasil dikirim.')
                ->assertPresent('@evaluation-readonly')
                ->assertSee("{$rating} / 5")
                ->assertSee($comment);
        });

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }
}