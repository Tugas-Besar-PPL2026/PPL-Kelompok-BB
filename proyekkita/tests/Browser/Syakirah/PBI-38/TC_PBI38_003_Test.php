<?php

namespace Tests\Browser\Syakirah\PBI38;

use App\Models\Evaluation;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MaddieElordiEvaluationScenario;
use Tests\DuskTestCase;

class TC_PBI38_003_Test extends DuskTestCase
{
    use DatabaseTruncation, MaddieElordiEvaluationScenario;

    public function test_candidate_cannot_submit_umkm_evaluation_twice_and_stays_readonly_after_reload(): void
    {
        $this->browse(function (Browser $browser) {
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->completedAgreementStatus(),
                'Sweet Crumbs Bakery',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $url = "/kandidat/kesepakatan/{$agreement->id}/evaluasi";

            $browser->loginAs($candidateUser)
                ->visit($url);

            $browser->script("
                const radio = document.querySelector('input[name=\"rating\"][value=\"5\"]');
                if (radio) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
                document.getElementById('comment')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('Maddi Elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertMissing('[dusk="evaluation-readonly"]')
                ->type('comment', 'Brief jelas sejak awal, umpan balik revisi spesifik, dan pembayaran setiap termin tepat waktu.');

            $browser->script("
                document.querySelector('button[type=\"submit\"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->press('Kirim Evaluasi')
                ->waitForText('Evaluasi UMKM berhasil dikirim.', 10)
                ->assertPresent('[dusk="evaluation-readonly"]')
                ->assertDontSee('Kirim Evaluasi');

            $this->slowPause($browser, 2);
            $this->assertSame(1, Evaluation::query()->count());

            $browser->refresh();

            $this->slowPause($browser, 2)
                ->assertPresent('[dusk="evaluation-readonly"]')
                ->assertDontSee('Kirim Evaluasi');

            $browser->visit($url);

            $this->slowPause($browser, 2)
                ->assertPresent('[dusk="evaluation-readonly"]')
                ->assertDontSee('Kirim Evaluasi');

            $this->assertSame(1, Evaluation::query()->count());

            $evaluation = Evaluation::query()->first();
            $this->assertSame(5, (int) $evaluation->rating);
            $this->assertSame(
                'Brief jelas sejak awal, umpan balik revisi spesifik, dan pembayaran setiap termin tepat waktu.',
                $evaluation->comment
            );
        });
    }
}