<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\SubmissionStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\ProgressUpdate;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * PBI-31 / PBI-32 / PBI-33 - Kandidat menyerahkan hasil pekerjaan, UMKM meninjau, kandidat mengirim versi perbaikan.
 */
class PenyerahanHasilTest extends TestCase
{
    use RefreshDatabase, UsesInMemoryDatabase, BuildsApplicationScenario;

    private User $umkm;

    private User $kandidat;

    private Agreement $agreement;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Carbon::setTestNow('2026-12-10 03:00:00');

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
            'deadline' => '2026-12-31',
            'total_compensation' => 2500000,
            'revision_limit' => 2,
            'status' => AgreementStatus::Active,
            'approved_at' => '2026-12-01 02:00:00',
        ]);
        ProgressUpdate::create(['agreement_id' => $this->agreement->id, 'note' => 'Sketsa awal', 'percentage' => 40]);
    }

    private function serahkan(string $deskripsi = 'Hasil versi pertama')
    {
        return $this->actingAs($this->kandidat)->post(route('kandidat.kesepakatan.penyerahan.store', $this->agreement), [
            'description' => $deskripsi,
            'result_link' => 'https://drive.example.com/hasil',
            'file' => UploadedFile::fake()->create('Desain Final.pdf', 120, 'application/pdf'),
        ]);
    }

    private function tinjau(string $keputusan, ?string $catatan = null)
    {
        return $this->actingAs($this->umkm)->post(route('umkm.kesepakatan.tinjau.store', $this->agreement), [
            'submission_id' => Submission::latest('version_number')->value('id'),
            'decision' => $keputusan,
            'note' => $catatan,
        ]);
    }

    public function test_kandidat_menyerahkan_versi_pertama(): void
    {
        $this->serahkan()->assertSessionHas('success', 'Hasil pekerjaan Versi 1 berhasil diserahkan dan berstatus Menunggu Tinjauan.');

        $submission = Submission::firstOrFail();
        $this->assertSame(SubmissionStatus::Submitted, $submission->status);
        $this->assertSame('submissions/'.$this->agreement->id.'/v1/desain-final.pdf', $submission->file_path);
        Storage::disk('local')->assertExists($submission->file_path);

        $this->serahkan()->assertSessionHas('error', 'Hasil pekerjaan Versi 1 sedang ditinjau UMKM. Versi baru belum dapat dikirim.');
    }

    public function test_halaman_penyerahan_kandidat(): void
    {
        $this->serahkan();

        $page = $this->actingAs($this->kandidat)->get(route('kandidat.kesepakatan.penyerahan.index', $this->agreement))->assertOk();

        $this->assertSame('Kesepakatan #'.$this->agreement->id, $page->viewData('code'));
        $this->assertSame('Dimas Pratama', $page->viewData('candidateName'));
        $this->assertSame('31 Des 2026', $page->viewData('deadline'));
        $this->assertSame(['done', 'done', 'current', 'todo', 'todo'], array_column($page->viewData('stages'), 'state'));
        $this->assertSame('Progres 40%', $page->viewData('stages')[1]['note']);
        $this->assertSame('submitted', $page->viewData('form')['blocker']);
        $row = $page->viewData('history')[0];
        $this->assertSame('Menunggu Tinjauan', $row['statusLabel']);
        $this->assertSame('10 Des 2026, 10.00 WIB', $row['submittedAt']);
        $this->assertSame('desain-final.pdf', $row['fileName']);
        $this->assertSame(route('kandidat.kesepakatan.penyerahan.berkas', [$this->agreement, Submission::first()]), $row['fileUrl']);
    }

    public function test_umkm_meminta_revisi_lalu_kandidat_mengirim_versi_perbaikan(): void
    {
        $this->serahkan();
        $this->tinjau('revision', 'Warna logo kurang kontras.')->assertSessionHas('success');

        $page = $this->actingAs($this->kandidat)->get(route('kandidat.kesepakatan.penyerahan.index', $this->agreement));
        $this->assertSame('revision', $page->viewData('form')['mode']);
        $this->assertSame(['version' => 1, 'note' => 'Warna logo kurang kontras.', 'requestedAt' => '10 Des 2026, 10.00 WIB', 'used' => 1, 'limit' => 2], $page->viewData('revision'));

        $this->serahkan('Hasil perbaikan')->assertSessionHas('success', 'Hasil pekerjaan Versi 2 berhasil diserahkan dan berstatus Menunggu Tinjauan.');

        $review = $this->actingAs($this->umkm)->get(route('umkm.kesepakatan.tinjau.index', $this->agreement))->assertOk();
        $this->assertSame(2, $review->viewData('latest')['version']);
        $this->assertSame(route('umkm.kesepakatan.penyerahan.berkas', [$this->agreement, Submission::where('version_number', 2)->first()]), $review->viewData('latest')['fileUrl']);
        $this->assertSame(['used' => 1, 'limit' => 2, 'remaining' => 1, 'percent' => 50, 'canRequest' => true], $review->viewData('revision'));
        $this->assertSame('Warna logo kurang kontras.', $review->viewData('history')[1]['note']);
    }

    public function test_kandidat_dan_umkm_mengunduh_berkas(): void
    {
        $this->serahkan();
        $submission = Submission::firstOrFail();

        $this->actingAs($this->kandidat)->get(route('kandidat.kesepakatan.penyerahan.berkas', [$this->agreement, $submission]))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->umkm)->get(route('umkm.kesepakatan.penyerahan.berkas', [$this->agreement, $submission]))
            ->assertOk();

        Storage::disk('local')->delete($submission->file_path);
        $this->actingAs($this->umkm)->get(route('umkm.kesepakatan.penyerahan.berkas', [$this->agreement, $submission]))
            ->assertNotFound()->assertSee('Kembali ke Tinjau Hasil');
        $this->actingAs($this->kandidat)->get(route('kandidat.kesepakatan.penyerahan.berkas', [$this->agreement, $submission]))
            ->assertNotFound()->assertSee('Kembali ke Penyerahan Hasil');
    }

    public function test_setelah_disetujui_tidak_bisa_menyerahkan_lagi(): void
    {
        $this->serahkan();
        $this->tinjau('approve', 'Sudah sesuai.')->assertSessionHas('success');

        $page = $this->actingAs($this->kandidat)->get(route('kandidat.kesepakatan.penyerahan.index', $this->agreement));
        $this->assertSame('approved', $page->viewData('form')['blocker']);
        $this->assertSame('Sudah sesuai.', $page->viewData('history')[0]['note']);
        $this->serahkan()->assertSessionHas('error', 'Hasil pekerjaan sudah disetujui UMKM. Penyerahan baru tidak diperlukan.');
    }
}
