<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_002_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_gagal_evaluasi_jika_status_kesepakatan_belum_selesai(): void
    {
        $umkm = User::factory()->create(['role' => 'umkm']);
        $candidate = User::factory()->create(['role' => 'kandidat']);

        $agreement = Agreement::create([
            'umkm_user_id' => $umkm->id,
            'candidate_user_id' => $candidate->id,
            'status' => AgreementStatus::Active,
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertPresent('@evaluation-locked-status')
                ->assertSee('Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus Selesai.')
                ->assertMissing('@btn-submit-evaluation');
        });

        $this->assertDatabaseMissing('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
        ]);
    }
}