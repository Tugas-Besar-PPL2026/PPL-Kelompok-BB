<?php

namespace Tests\Browser\Syakirah\PBI37;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

class TC_PBI37_004_Test extends DuskTestCase
{
    use UsesDuskTestDatabase;

    public function test_validasi_input_rating_dan_komentar_kosong(): void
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
                ->click('@btn-submit-evaluation')
                ->waitFor('@alert-error')
                ->assertSee('Rating bintang wajib dipilih.')
                ->assertSee('Komentar evaluasi wajib diisi.');
        });

        $this->assertDatabaseMissing('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id' => $umkm->id,
        ]);
    }
}