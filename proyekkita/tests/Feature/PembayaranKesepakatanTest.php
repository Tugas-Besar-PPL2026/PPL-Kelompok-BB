<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * PBI-34 / PBI-35 / PBI-36 - UMKM mencatat pembayaran termin, kandidat mengonfirmasi atau melaporkan pembayaran.
 */
class PembayaranKesepakatanTest extends TestCase
{
    use RefreshDatabase, UsesInMemoryDatabase, BuildsApplicationScenario;

    private User $umkm;

    private User $kandidat;

    private Agreement $agreement;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->umkm = $this->makeUmkm();
        $project = $this->makeProject(['title' => 'Desain Label Kopi'], $this->umkm->umkmProfile);
        $this->kandidat = $this->makeKandidat(['full_name' => 'Dimas Pratama']);
        $application = Application::create([
            'project_id' => $project->id,
            'candidate_profile_id' => $this->kandidat->candidateProfile->id,
            'message' => $this->validMessage(),
            'status' => ApplicationStatus::Accepted,
        ]);
        $this->agreement = Agreement::create([
            'application_id' => $application->id,
            'scope' => 'Desain label',
            'deliverables' => 'File desain',
            'deadline' => now()->addDays(30)->toDateString(),
            'total_compensation' => 2500000,
            'revision_limit' => 2,
            'status' => AgreementStatus::Active,
        ]);
    }

    private function term(int $number)
    {
        return $this->agreement->application->project->paymentTerms()->where('term_number', $number)->firstOrFail();
    }

    private function catat(int $number)
    {
        return $this->actingAs($this->umkm)->post(route('umkm.kesepakatan.pembayaran.store', $this->agreement), [
            'payment_term_id' => $this->term($number)->id,
            'paid_at' => now()->toDateString(),
            'reference_number' => 'TRX-00'.$number,
            'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
        ]);
    }

    public function test_umkm_melihat_halaman_pembayaran_termin(): void
    {
        $response = $this->actingAs($this->umkm)->get(route('umkm.kesepakatan.pembayaran.index', $this->agreement))->assertOk();

        $this->assertSame([1, 2], $response->viewData('terms')->pluck('term_number')->all());
        $this->assertCount(0, $response->viewData('paymentsByTerm'));
    }

    public function test_umkm_lain_tidak_boleh_membuka_halaman_pembayaran(): void
    {
        $this->actingAs($this->makeUmkm(['business_name' => 'Roti Andi']))
            ->get(route('umkm.kesepakatan.pembayaran.index', $this->agreement))
            ->assertForbidden();
    }

    public function test_umkm_mencatat_pembayaran_termin(): void
    {
        $this->catat(1)
            ->assertRedirect(route('umkm.kesepakatan.pembayaran.index', $this->agreement))
            ->assertSessionHas('success', 'Pembayaran Termin 1 beserta bukti transfer berhasil dicatat.');

        $payment = Payment::firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('TRX-001', $payment->reference_number);
        $this->assertEquals(1250000, $payment->amount);
        Storage::disk('public')->assertExists($payment->proof_file);

        $this->catat(1)->assertSessionHasErrors(['payment_term_id' => 'Termin ini sudah tercatat dibayar atau sudah dikonfirmasi.']);
    }

    public function test_pembayaran_tidak_bisa_dicatat_pada_kesepakatan_tidak_aktif(): void
    {
        $this->agreement->update(['status' => AgreementStatus::Completed]);

        $this->catat(1)->assertSessionHasErrors(['payment_term_id' => 'Pembayaran termin hanya dapat dicatat pada kesepakatan yang berstatus aktif.']);
        $this->assertSame(0, Payment::count());
    }

    public function test_kandidat_melihat_baris_dan_ringkasan_pembayaran(): void
    {
        $this->catat(1);

        $response = $this->actingAs($this->kandidat)->get(route('kandidat.pembayaran.index'))->assertOk();

        $rows = $response->viewData('rows');
        $this->assertSame([2, 1], $rows->map(fn ($row) => $row['term']->term_number)->all());
        $this->assertSame([PaymentStatus::Pending, PaymentStatus::Paid], $rows->pluck('status')->all());
        $this->assertSame(['total' => 1250000.0, 'count' => 1], $response->viewData('summary')['paid']);
        $this->assertSame(1, $response->viewData('selected')['term']->term_number);
    }

    public function test_kandidat_mengonfirmasi_pembayaran_dan_umkm_diberi_tahu(): void
    {
        $this->catat(1);
        $payment = Payment::firstOrFail();

        $this->actingAs($this->kandidat)->patch(route('kandidat.pembayaran.konfirmasi', $payment))
            ->assertSessionHas('success', 'Penerimaan pembayaran berhasil dikonfirmasi.');

        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->umkm->id,
            'type' => 'payment_confirmed',
            'message' => 'Dimas Pratama mengonfirmasi penerimaan pembayaran Termin 1 sebesar Rp1.250.000.',
            'related_type' => 'agreement',
            'related_id' => $this->agreement->id,
        ]);

        $this->actingAs($this->kandidat)->patch(route('kandidat.pembayaran.konfirmasi', $payment))
            ->assertSessionHas('error', 'Pembayaran ini tidak sedang menunggu konfirmasi.');
    }

    public function test_kesepakatan_selesai_setelah_hasil_disetujui_dan_semua_termin_dikonfirmasi(): void
    {
        Submission::create([
            'agreement_id' => $this->agreement->id,
            'version_number' => 1,
            'description' => 'Hasil akhir',
            'status' => SubmissionStatus::Approved,
            'submitted_at' => now(),
        ]);
        $this->catat(1);
        $this->catat(2);

        foreach (Payment::orderBy('id')->get() as $i => $payment) {
            $response = $this->actingAs($this->kandidat)->patch(route('kandidat.pembayaran.konfirmasi', $payment));
        }

        $response->assertSessionHas('success', 'Penerimaan pembayaran berhasil dikonfirmasi. Seluruh termin lunas, kesepakatan kini berstatus Selesai.');
        $this->assertSame(AgreementStatus::Completed, $this->agreement->fresh()->status);
    }

    public function test_kandidat_melaporkan_pembayaran_belum_diterima(): void
    {
        $this->catat(2);
        $payment = Payment::firstOrFail();

        $this->actingAs($this->kandidat)->patch(route('kandidat.pembayaran.laporkan', $payment), ['candidate_note' => 'Dana belum masuk rekening.'])
            ->assertSessionHas('success', 'Laporan berhasil dikirim. UMKM akan diberi tahu.');

        $this->assertSame(PaymentStatus::Reported, $payment->fresh()->status);
        $this->assertSame('Dana belum masuk rekening.', $payment->fresh()->candidate_note);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->umkm->id,
            'type' => 'payment_reported',
            'message' => 'Dimas Pratama melaporkan pembayaran Termin 2 sebesar Rp1.250.000 belum diterima.',
        ]);
        $this->assertSame(2, Notification::count());
        $this->assertSame(1, Notification::where('user_id', $this->umkm->id)->count());
    }
}
