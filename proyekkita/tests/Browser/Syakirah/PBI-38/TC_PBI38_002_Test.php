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

    public function test_candidate_cannot_submit_umkm_evaluation_without_rating(): void
    {
        $this->browse(function (Browser $browser) {
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->completedAgreementStatus(),
                'Kopi Nusantara',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $browser->loginAs($candidateUser)
                ->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $browser->script("
                document.querySelectorAll('input[name=\"rating\"]').forEach(r => r.checked = false);
                document.getElementById('comment')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('maddie elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Kopi Nusantara')
                ->type('comment', 'Komentar tanpa memilih rating.');

            $browser->script("
                document.querySelector('button[type=\"submit\"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->press('Kirim Evaluasi');

            $this->slowPause($browser, 2)
                ->assertPathIs("/kandidat/kesepakatan/{$agreement->id}/evaluasi")
                ->assertDontSee('Evaluasi UMKM berhasil dikirim.')
                ->assertDontSee('Evaluasi Sudah Terkirim');

            $this->assertSame(0, Evaluation::query()->count());
        });
    }

    public function test_candidate_can_submit_umkm_evaluation_without_optional_comment(): void
    {
        $this->browse(function (Browser $browser) {
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->completedAgreementStatus(),
                'Kopi Nusantara',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $browser->loginAs($candidateUser)
                ->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $browser->script("
                const radio = document.querySelector('input[name=\"rating\"][value=\"4\"]');
                if (radio) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
                document.querySelector('button[type=\"submit\"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('maddie elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Kopi Nusantara')
                ->assertSee('4 - Baik');

            $this->slowPause($browser, 2)
                ->press('Kirim Evaluasi')
                ->waitForText('Evaluasi UMKM berhasil dikirim.', 10)
                ->assertSee('Evaluasi Sudah Terkirim');

            $this->slowPause($browser, 2);

            $evaluation = Evaluation::query()->first();
            $this->assertNotNull($evaluation);
            $this->assertSame($candidateUser->id, (int) $evaluation->reviewer_id);
            $this->assertSame(4, (int) $evaluation->rating);
            $this->assertNull($evaluation->comment);
        });
    }
}