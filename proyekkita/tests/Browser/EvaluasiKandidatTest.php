<?php

namespace Tests\Browser;

use App\Enums\UserRole;
use App\Models\Agreement;
use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class EvaluasiKandidatTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function siapkanKesepakatanSelesai(): array
    {
        // TODO: sesuaikan dengan UmkmProfile, CandidateProfile, Application, dan enum status.
        $umkm = User::factory()->create([
            'name' => 'Sweet Crumbs Bakery',
            'role' => UserRole::Umkm,
        ]);
        // TODO: buat UmkmProfile untuk $umkm (nama usaha "Sweet Crumbs Bakery")

        $kandidat = User::factory()->create([
            'name' => 'Fajar Pratama',
            'role' => UserRole::Kandidat,
        ]);
        // TODO: buat CandidateProfile untuk $kandidat

        // TODO: buat Project "Redesain Katalog Digital & Label Kemasan"
        // TODO: buat Application (kandidat melamar, status Accepted)
        // TODO: buat Agreement dengan status selesai/completed, approved_at = 2026-11-30
        // TODO: buat Payment termin terakhir berstatus diterima, tanggal 2026-12-01

        $agreement = Agreement::firstOrFail(); // ganti dengan agreement yang barusan dibuat

        return [$umkm, $kandidat, $agreement];
    }

    public function test_umkm_dapat_mengevaluasi_kandidat(): void
    {
        [$umkm, $kandidat, $agreement] = $this->siapkanKesepakatanSelesai();

        $this->browse(function (Browser $browser) use ($umkm, $agreement) {
            $browser->loginAs($umkm)
                ->visit('/umkm/evaluasi')   // TODO: ganti dengan route asli
                ->waitForText('Evaluasi Kandidat')
                ->assertSee('Sweet Crumbs Bakery')
                ->assertDontSee('Kopi Nusantara')
                ->assertSee('Fajar Pratama')
                ->assertSee('Evaluasi hanya dapat diberikan satu kali')
                ->click('@star-5')
                ->assertSee('5 · Sangat baik')
                ->type('@komentar', 'Desain rapi dan file siap cetak tanpa kendala di percetakan.')
                ->press('Kirim Evaluasi')
                ->waitForText('berhasil'); // TODO: samakan dengan pesan sukses asli
        });

        $this->assertDatabaseHas('evaluations', [
            'agreement_id' => $agreement->id,
            'reviewer_id'  => $umkm->id,
            'reviewee_id'  => $kandidat->id,
            'rating'       => 5,
        ]);
    }

    public function test_evaluasi_hanya_bisa_sekali(): void
    {
        [$umkm, $kandidat, $agreement] = $this->siapkanKesepakatanSelesai();

        Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id'  => $umkm->id,
            'reviewee_id'  => $kandidat->id,
            'rating'       => 4,
            'comment'      => 'Bagus',
        ]);

        $this->browse(function (Browser $browser) use ($umkm) {
            $browser->loginAs($umkm)
                ->visit('/umkm/evaluasi') // TODO: route asli
                ->assertDontSee('Kirim Evaluasi');
        });
    }
}