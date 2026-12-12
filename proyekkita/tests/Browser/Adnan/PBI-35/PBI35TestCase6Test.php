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
 * TC-PBI35-006 (Keamanan): Guest, UMKM, dan kandidat lain tidak berwenang.
 */
class PBI35TestCase6Test extends DuskTestCase
{
    use DatabaseMigrations;

    private const ROUTE_PEMBAYARAN = 'kandidat.kesepakatan.pembayaran.index'; // SESUAIKAN

    private function siapkanData(): array
    {
        $umkmUser = User::factory()->umkm()->create();
        $kandidat = User::factory()->kandidat()->create(['name' => 'Fajar Pratama']);
        $kandidatLain = User::factory()->kandidat()->create(['name' => 'Nadia Putri']);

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
        CandidateProfile::create([
            'user_id' => $kandidatLain->id, 'full_name' => 'Nadia Putri', 'headline' => 'Ilustrator',
            'university' => 'UPI', 'major' => 'S1 DKV', 'city' => 'Bandung', 'summary' => 'Mahasiswa DKV.',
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

        return compact('umkmUser', 'kandidat', 'kandidatLain', 'kesepakatan', 'pembayaran');
    }

    public function test_tc_pbi35_006_guest_diarahkan_ke_login(): void
    {
        $d = $this->siapkanData();

        $this->browse(function (Browser $browser) use ($d) {
            $browser->logout()
                ->visit(route(self::ROUTE_PEMBAYARAN, $d['kesepakatan']))
                ->assertPathIs('/login');
        });

        $this->assertSame(PaymentStatus::Paid, $d['pembayaran']->fresh()->status);
    }

    public function test_tc_pbi35_006_umkm_tidak_berwenang(): void
    {
        $d = $this->siapkanData();

        $this->browse(function (Browser $browser) use ($d) {
            $browser->loginAs($d['umkmUser'])
                ->visit(route(self::ROUTE_PEMBAYARAN, $d['kesepakatan']))
                ->assertSee('403')
                ->assertDontSee('Konfirmasi Sudah Diterima')
                ->assertDontSee('TRX-BCA-0112-778201');
        });

        $this->assertSame(PaymentStatus::Paid, $d['pembayaran']->fresh()->status);
    }

    public function test_tc_pbi35_006_kandidat_lain_tidak_berwenang(): void
    {
        $d = $this->siapkanData();

        $this->browse(function (Browser $browser) use ($d) {
            $browser->loginAs($d['kandidatLain'])
                ->visit(route(self::ROUTE_PEMBAYARAN, $d['kesepakatan']))
                ->assertDontSee('Konfirmasi Sudah Diterima')
                ->assertDontSee('TRX-BCA-0112-778201');
        });

        $this->assertSame(PaymentStatus::Paid, $d['pembayaran']->fresh()->status);
    }
}