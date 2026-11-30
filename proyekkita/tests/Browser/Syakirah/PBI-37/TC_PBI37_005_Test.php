<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_005_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_evaluasi_satu_arah_hanya_tercatat_untuk_kandidat(): void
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
                ->type('@input-comment', 'Tepat waktu')
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-success');
        });

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
        ]);

        $this->assertDatabaseMissing('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $candidate->id,
            'reviewee_id' => $umkm->id,
        ]);
    }
}