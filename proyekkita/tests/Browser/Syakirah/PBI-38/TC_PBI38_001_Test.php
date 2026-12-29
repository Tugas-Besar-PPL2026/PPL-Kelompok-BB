<?php

namespace Tests\Browser\Syakirah\PBI38;

use App\Models\Evaluation;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MaddieElordiEvaluationScenario;
use Tests\DuskTestCase;

class TC_PBI38_001_Test extends DuskTestCase
{
    use DatabaseTruncation, MaddieElordiEvaluationScenario;

    public function test_candidate_can_submit_umkm_evaluation_once_and_sees_readonly_state(): void
    {
        $this->browse(function (Browser $browser) {
            [$candidateUser, $agreement] = $this->buildMaddieAgreement(
                $this->completedAgreementStatus(),
                'Sweet Crumbs Bakery',
                'Redesain Katalog Digital & Label Kemasan'
            );

            $browser->loginAs($candidateUser)
                ->visit("/kandidat/kesepakatan/{$agreement->id}/evaluasi");

            $this->slowPause($browser, 2)
                ->assertSee('Maddi Elordi')
                ->assertSee('Evaluasi UMKM')
                ->assertSee('Berikan penilaian terhadap UMKM setelah kesepakatan selesai.')
                ->assertSee('Kesepakatan selesai')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertSee('UMKM Terverifikasi')
                ->assertSee('Redesain Katalog Digital & Label Kemasan')
                ->assertSee('Selesai')
                ->assertSee('Belum dipilih')
                ->assertSee('Skala 1–5.')
                ->assertSee('Opsional, ditampilkan bersama rating.')
                ->assertSee('Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.')
                ->assertSee('Untuk Apa Evaluasi Ini?')
                ->assertSee('Rata-rata saat ini')
                ->assertMissing('[dusk="evaluation-readonly"]');

            $browser->script("
                const radio = document.querySelector('input[name=\"rating\"][value=\"5\"]');
                if (radio) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
                document.getElementById('comment')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            ");

            $this->slowPause($browser, 2)
                ->assertSee('5 - Sangat baik')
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

            $evaluation = Evaluation::query()->first();
            $this->assertNotNull($evaluation);
            $this->assertSame($candidateUser->id, (int) $evaluation->reviewer_id);
            $this->assertSame(5, (int) $evaluation->rating);
        });
    }
}