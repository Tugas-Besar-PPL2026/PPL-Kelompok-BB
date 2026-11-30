<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_001_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_evaluasi_kandidat_berhasil_saat_kesepakatan_selesai(): void
    {
        $umkm = User::factory()->create(['role' => 'umkm']);
        $candidate = User::factory()->create(['role' => 'kandidat']);

        $agreement = Agreement::create([
            'umkm_user_id' => $umkm->id,
            'candidate_user_id' => $candidate->id,
            'status' => AgreementStatus::Completed,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->select('@input-rating', '5')
                ->type('@input-comment', 'Hasil pekerjaan sangat rapi dan komunikatif')
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-success')
                ->assertSee('Evaluasi kandidat berhasil dikirim.')
                ->assertPresent('@evaluation-readonly')
                ->assertSeeIn('@readonly-rating', '5 / 5')
                ->assertSeeIn('@readonly-comment', 'Hasil pekerjaan sangat rapi dan komunikatif');
        });

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => 5,
            'comment' => 'Hasil pekerjaan sangat rapi dan komunikatif',
        ]);
    }
}