<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * PBI-23 - Menutup proyek: perubahan status, notifikasi pelamar yang belum diputuskan, penutupan ganda,
 * dan hak akses (AC-11) yang tidak bisa dicoba lewat tombol.
 */
class TutupProyekTest extends TestCase
{
    use RefreshDatabase, UsesInMemoryDatabase, BuildsApplicationScenario;

    private const ALASAN = 'Kebutuhan proyek sudah terpenuhi';

    private User $umkm;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->umkm = $this->makeUmkm();
        $this->project = $this->makeProject([], $this->umkm->umkmProfile);
    }

    private function lamaran(ApplicationStatus $status): Application
    {
        return Application::create([
            'project_id' => $this->project->id,
            'candidate_profile_id' => $this->makeKandidat()->candidateProfile->id,
            'message' => $this->validMessage(),
            'status' => $status,
        ]);
    }

    private function tutup(?User $user = null, array $data = ['alasan' => self::ALASAN])
    {
        return $this->actingAs($user ?? $this->umkm)
            ->from(route('umkm.proyek.index'))
            ->patch(route('umkm.proyek.tutup', $this->project), $data);
    }

    private function jumlahNotifikasi(): int
    {
        return Notification::where('related_type', Project::class)->where('related_id', $this->project->id)->count();
    }

    public function test_umkm_menutup_proyek_dan_pelamar_belum_diputuskan_diberi_tahu(): void
    {
        $menunggu = $this->lamaran(ApplicationStatus::Pending);
        $terpilih = $this->lamaran(ApplicationStatus::Shortlisted);
        $diterima = $this->lamaran(ApplicationStatus::Accepted);
        $ditolak = $this->lamaran(ApplicationStatus::Rejected);

        $this->tutup()
            ->assertRedirect(route('umkm.proyek.index'))
            ->assertSessionHas('success', 'Proyek ditutup. 2 pelamar yang belum diputuskan diberi tahu.');

        $this->assertSame(ProjectStatus::Closed, $this->project->refresh()->status);
        $this->assertNotNull($this->project->published_at);

        $pesan = 'Proyek ' . $this->project->title . ' sudah ditutup oleh ' . $this->umkm->umkmProfile->business_name
            . ' dan tidak menerima lamaran baru. Alasan: ' . self::ALASAN . '.';

        foreach ([$menunggu, $terpilih] as $lamaran) {
            $this->assertSame(1, Notification::where('user_id', $lamaran->candidateProfile->user_id)->where('message', $pesan)->count());
        }
        foreach ([$diterima, $ditolak] as $lamaran) {
            $this->assertSame(0, Notification::where('user_id', $lamaran->candidateProfile->user_id)->count());
        }
    }

    public function test_status_lamaran_tidak_berubah_setelah_proyek_ditutup(): void
    {
        $lamaran = collect(ApplicationStatus::cases())
            ->reject(fn (ApplicationStatus $status) => $status === ApplicationStatus::Cancelled)
            ->mapWithKeys(fn (ApplicationStatus $status) => [$status->value => $this->lamaran($status)]);

        $this->tutup()->assertSessionHas('success');

        foreach ($lamaran as $status => $application) {
            $this->assertSame($status, $application->refresh()->status->value);
        }
    }

    public function test_tanpa_pelamar_belum_diputuskan_pesan_tanpa_jumlah(): void
    {
        $this->lamaran(ApplicationStatus::Accepted);

        $this->tutup()->assertSessionHas('success', 'Proyek ditutup.');
        $this->assertSame(0, $this->jumlahNotifikasi());
    }

    public function test_penutupan_ganda_tidak_mengirim_notifikasi_dua_kali(): void
    {
        $this->lamaran(ApplicationStatus::Pending);

        $this->tutup()->assertSessionHas('success');
        $this->tutup()
            ->assertRedirect(route('umkm.proyek.index'))
            ->assertSessionHas('error', 'Proyek ini sudah ditutup atau belum dipublikasikan.');

        $this->assertSame(1, $this->jumlahNotifikasi());
    }

    public function test_proyek_dengan_status_selain_dipublikasikan_tidak_bisa_ditutup(): void
    {
        foreach ([ProjectStatus::Draft, ProjectStatus::PendingReview, ProjectStatus::RevisionRequested, ProjectStatus::Rejected] as $status) {
            $this->project->update(['status' => $status]);

            $this->tutup()->assertSessionHas('error', 'Proyek ini sudah ditutup atau belum dipublikasikan.');
            $this->assertSame($status, $this->project->refresh()->status);
        }
    }

    public function test_alasan_wajib_dipilih_dari_pilihan_yang_tersedia(): void
    {
        $this->tutup(null, [])->assertSessionHasErrors(['alasan' => 'Pilih alasan penutupan.']);
        $this->tutup(null, ['alasan' => 'Alasan lain di luar pilihan'])->assertSessionHasErrors(['alasan' => 'Pilih alasan penutupan.']);

        $this->assertSame(ProjectStatus::Published, $this->project->refresh()->status);
    }

    public function test_umkm_lain_tidak_bisa_menutup_proyek(): void
    {
        $this->lamaran(ApplicationStatus::Pending);

        $this->tutup($this->makeUmkm())->assertForbidden();

        $this->assertSame(ProjectStatus::Published, $this->project->refresh()->status);
        $this->assertSame(0, $this->jumlahNotifikasi());
    }

    public function test_kandidat_tidak_bisa_menutup_proyek(): void
    {
        $this->tutup($this->makeKandidat())->assertForbidden();

        $this->assertSame(ProjectStatus::Published, $this->project->refresh()->status);
    }

    public function test_tombol_tutup_proyek_hanya_di_kartu_dipublikasikan(): void
    {
        $draf = $this->makeProject(['title' => 'Foto Produk Katalog Kopi Gayo', 'status' => ProjectStatus::Draft], $this->umkm->umkmProfile);

        $this->actingAs($this->umkm)
            ->get(route('umkm.proyek.index'))
            ->assertOk()
            ->assertSee('dusk="tutup-proyek-' . $this->project->id . '"', false)
            ->assertDontSee('dusk="tutup-proyek-' . $draf->id . '"', false);
    }
}
