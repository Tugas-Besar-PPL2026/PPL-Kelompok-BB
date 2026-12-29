<?php

namespace Tests\Browser\Syakirah\PBI38;

use App\Models\Evaluation;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MaddieElordiEvaluationScenario;
use Tests\DuskTestCase;

class TC_PBI38_002_Test extends DuskTestCase
{
    use DatabaseTruncation, MaddieElordiEvaluationScenario;

    public function test_candidate_evaluation_validation_and_optional_comment_behavior(): void
    {
        $this->browse(function (Browser $browser) {
            // Skenario 1: gagal submit tanpa rating
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->completedAgreementStatus(),
                'Sweet Crumbs Bakery',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $browser->loginAs($candidateUser)
                ->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $browser->script("
                document.querySelectorAll('input[name=\"rating\"]').forEach(r => r.checked = false);
                document.getElementById('comment')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('Maddi Elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Sweet Crumbs Bakery')
                ->type('comment', 'Komentar tanpa memilih rating.');

            $browser->script("
                document.querySelector('button[type=\"submit\"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->press('Kirim Evaluasi');

            $this->slowPause($browser, 2)
                ->assertPathIs("/kandidat/kesepakatan/{$agreement->id}/evaluasi")
                ->assertDontSee('Evaluasi UMKM berhasil dikirim.')
                ->assertMissing('[dusk="evaluation-readonly"]');

            $this->assertSame(0, Evaluation::query()->count());

            // Skenario 2: berhasil submit tanpa komentar opsional
            $browser->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $browser->script("
                const radio = document.querySelector('input[name=\"rating\"][value=\"4\"]');
                if (radio) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
                document.querySelector('button[type=\"submit\"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('Maddi Elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('4 - Baik')
                ->assertMissing('[dusk="evaluation-readonly"]');

            $this->slowPause($browser, 2)
                ->press('Kirim Evaluasi')
                ->waitForText('Evaluasi UMKM berhasil dikirim.', 10)
                ->assertPresent('[dusk="evaluation-readonly"]');

            $this->slowPause($browser, 2);

            $evaluation = Evaluation::query()->first();
            $this->assertNotNull($evaluation);
            $this->assertSame($candidateUser->id, (int) $evaluation->reviewer_id);
            $this->assertSame(4, (int) $evaluation->rating);
            $this->assertNull($evaluation->comment);
        });
    }
}