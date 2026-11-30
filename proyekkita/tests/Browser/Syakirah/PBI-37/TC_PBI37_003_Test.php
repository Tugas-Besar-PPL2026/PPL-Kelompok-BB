<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Evaluation;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_003_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_pencegahan_evaluasi_ganda_oleh_umkm(): void
    {
        $umkm = User::factory()->create(['role' => 'umkm']);
        $candidate = User::factory()->create(['role' => 'kandidat']);

        $agreement = Agreement::create([
            'umkm_user_id' => $umkm->id,
            'candidate_user_id' => $candidate->id,
            'status' => AgreementStatus::Completed,
        ]);

        Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
            'reviewee_id' => $candidate->id,
            'rating' => 4,
            'comment' => 'Penilaian awal',
        ]);

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit("/umkm/kesepakatan/{$agreement->id}/evaluasi-kandidat")
                ->assertPresent('@evaluation-readonly')
                ->assertSee('Evaluasi Sudah Terkirim (Read-Only)')
                ->assertSeeIn('@readonly-comment', 'Penilaian awal')
                ->assertMissing('@btn-submit-evaluation');
        });

        $this->assertEquals(1, Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $umkm->id)
            ->count());
    }
}