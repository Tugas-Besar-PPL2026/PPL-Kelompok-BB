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

        $this->seedOtherEvaluations($data);

        $umkm = $data['umkm'];
        $agreement = $data['agreement'];

        $comment = 'Mencoba kirim evaluasi tanpa memilih rating.';

        $this->browse(function (Browser $browser) use ($umkm, $agreement, $comment) {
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
                ->select('@input-rating', '')
                ->type('@input-comment', $comment)
                ->pause(300)
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-error')
                ->assertMissing('@evaluation-readonly');
        });

        $this->assertDatabaseMissing('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
        ]);
    }
}