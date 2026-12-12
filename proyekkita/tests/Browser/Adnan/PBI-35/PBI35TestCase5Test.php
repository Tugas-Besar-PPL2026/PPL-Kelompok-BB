<?php

namespace Tests\Browser\Adnan\PBI35;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\VerificationStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Payment;
use App\Models\PaymentTerm;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * TC-PBI35-005 (Boundary): batas karakter catatan laporan.
 */
class PBI35TestCase5Test extends DuskTestCase
{
    use DatabaseMigrations;

    private const ROUTE_PEMBAYARAN = 'kandidat.kesepakatan.pembayaran.index'; // SESUAIKAN
    private const FIELD_CATATAN = 'candidate_note';                          // SESUAIKAN
    private const BTN_KIRIM_LAPORAN = 'Kirim Laporan';                       // SESUAIKAN
    private const MAX_NOTE = 500;                                            // samakan dengan rule max:
    private const PESAN_MAKS = 'maksimal';                                   // SESUAIKAN

    private function siapkanData(): array
    {
        $umkmUser = User::factory()->umkm()->create();
        $kandidat = User::factory()->kandidat()->create(['name' => 'Fajar Pratama']);

        $umkm = UmkmProfile::create([
            'user_id' => $umkmUser->id, 'business_name' => 'Kopi Nusantara',
            'business_field' => 'Kuliner & Minuman', 'description' => 'UMKM pengolah kopi lokal.',
            'address' => 'Jl. Merdeka No. 10', 'city' => 'Bandung', 'contact_phone' => '081234567890',
            'verification_status' => VerificationStatus::Verified,
        ]);
        $profil = CandidateProfile::create([
            'user_id' => $kandidat->id, 'full_name' => 'Fajar Pratama', 'headline' => 'Desainer grafis',
            'university' => 'Telkom University', 'major' => 'S1 DKV', 'city' => 'Bandung', 'summary' => 'Mahasiswa DKV.',
        ]);
        $kat = Category::create(['name' => 'Desain Grafis & Branding', 'is_active' => true]);

        $proyek = Project::create([
            'umkm_profile_id' => $umkm->id, 'category_id' => $kat->id,
            'title' => 'Redesain Katalog Digital & Label Kemasan', 'description' => 'Redesain label dan katalog.',
            'expected_output' => 'Label 3 SKU, katalog 8 halaman',
            'application_deadline' => now()->addDays(7)->toDateString(),
            'target_completion_date' => now()->addDays(30)->toDateString(),
            'quota' => 1, 'total_compensation' => 2500000,
            'status' => ProjectStatus::Published, 'published_at' => now(),
        ]);
        $termin = PaymentTerm::create([
            'project_id' => $proyek->id, 'term_number' => 1, 'amount' => 1250000,
            'condition' => 'Uang muka setelah kesepakatan aktif',
        ]);
        $lamaran = Application::create([
            'project_id' => $proyek->id, 'candidate_profile_id' => $profil->id,
            'message' => 'Saya siap mengerjakan proyek ini.', 'status' => ApplicationStatus::Accepted,
        ]);
        $kesepakatan = Agreement::create([
            'application_id' => $lamaran->id, 'scope' => 'Redesain label dan katalog',
            'deliverables' => 'Label 3 SKU, katalog 8 halaman', 'deadline' => now()->addDays(30)->toDateString(),
            'total_compensation' => 2500000, 'revision_limit' => 2,
            'status' => AgreementStatus::Active, 'sent_at' => now(), 'approved_at' => now(),
        ]);
        $pembayaran = Payment::create([
            'agreement_id' => $kesepakatan->id, 'payment_term_id' => $termin->id, 'amount' => 1250000,
            'status' => PaymentStatus::Paid, 'paid_at' => now()->toDateString(),
            'reference_number' => 'TRX-BCA-0112-778201', 'proof_file' => 'bukti-pembayaran/agreement-1/bukti.jpg',
        ]);

        return compact('umkmUser', 'kandidat', 'kesepakatan', 'pembayaran');
    }

    /** Isi textarea lewat JS (maxlength dilepas) agar teks panjang tidak diketik satu per satu. */
    private function isiCatatan(Browser $browser, string $teks): void
    {
        $browser->script(
            "var el = document.querySelector(\"textarea[name='" . self::FIELD_CATATAN . "']\");"
            . "el.removeAttribute('maxlength'); el.value = '{$teks}';"
        );
    }

    public function test_tc_pbi35_005_catatan_melebihi_batas_ditolak(): void
    {
        $d = $this->siapkanData();

        $this->browse(function (Browser $browser) use ($d) {
            $jeda = (int) env('DUSK_JEDA', 1000);

            $browser->loginAs($d['kandidat'])
                ->visit(route(self::ROUTE_PEMBAYARAN, $d['kesepakatan']))
                ->pause($jeda);

            $this->isiCatatan($browser, str_repeat('a', self::MAX_NOTE + 1));

            $browser->press(self::BTN_KIRIM_LAPORAN)
                ->pause($jeda)
                ->assertSee(self::PESAN_MAKS);
        });

        $this->assertSame(PaymentStatus::Paid, $d['pembayaran']->fresh()->status);
    }

    public function test_tc_pbi35_005_catatan_tepat_batas_diterima(): void
    {
        $d = $this->siapkanData();
        $tepat = str_repeat('a', self::MAX_NOTE);

        $this->browse(function (Browser $browser) use ($d, $tepat) {
            $jeda = (int) env('DUSK_JEDA', 1000);

            $browser->loginAs($d['kandidat'])
                ->visit(route(self::ROUTE_PEMBAYARAN, $d['kesepakatan']))
                ->pause($jeda);

            $this->isiCatatan($browser, $tepat);

            $browser->press(self::BTN_KIRIM_LAPORAN)
                ->pause($jeda)
                ->assertSee(PaymentStatus::Reported->label());
        });

        $pembayaran = $d['pembayaran']->fresh();
        $this->assertSame(PaymentStatus::Reported, $pembayaran->status);
        $this->assertSame($tepat, $pembayaran->candidate_note);
    }
}