<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * PBI-42 - Memberi tahu pelamar tentang perubahan material proyek: satu notifikasi per pelamar aktif,
 * isi pesan, perubahan non-material, tanpa pelamar aktif, validasi gagal, dan batas 255 karakter.
 * Bagian yang tidak terlihat dari browser (baris di tabel notifications) diperiksa di sini.
 */
class NotifikasiPerubahanProyekTest extends TestCase
{
    use RefreshDatabase, UsesInMemoryDatabase, BuildsApplicationScenario;

    private const AKHIR_PESAN = '. Buka detail proyek untuk melihat perubahan.';

    private User $umkm;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->umkm = $this->makeUmkm();
        $this->project = $this->makeProject([], $this->umkm->umkmProfile);
    }

    /** Isian form sama dengan data tersimpan, $ubah menimpa kolom tertentu. */
    private function payload(array $ubah = []): array
    {
        $p = $this->project->fresh('skills');

        return array_merge([
            'title' => $p->title,
            'category_id' => $p->category_id,
            'skills' => $p->skills->pluck('id')->all(),
            'description' => $p->description,
            'expected_output' => $p->expected_output,
            'application_deadline' => $p->application_deadline->format('Y-m-d'),
            'target_completion_date' => $p->target_completion_date->format('Y-m-d'),
            'quota' => $p->quota,
        ], $ubah);
    }

    private function simpan(array $ubah, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->umkm)
            ->from(route('umkm.proyek.perbarui', $this->project))
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload($ubah));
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

    private function jumlahNotifikasi(): int
    {
        return Notification::where('type', 'perubahan_proyek')->count();
    }

    private function pesan(string $kolom): string
    {
        return 'Proyek ' . $this->project->title . ' diperbarui oleh Kopi Nusantara: ' . $kolom . self::AKHIR_PESAN;
    }

    public function test_satu_notifikasi_untuk_setiap_pelamar_aktif(): void
    {
        $aktif = [
            $this->lamaran(ApplicationStatus::Pending),
            $this->lamaran(ApplicationStatus::Shortlisted),
            $this->lamaran(ApplicationStatus::Accepted),
        ];
        $tidakAktif = [
            $this->lamaran(ApplicationStatus::Rejected),
            $this->lamaran(ApplicationStatus::Cancelled),
        ];

        $this->simpan(['description' => 'Deskripsi baru dengan tambahan 3 template unggahan Instagram.'])
            ->assertRedirect(route('umkm.proyek.index'))
            ->assertSessionHas('success', 'Perubahan proyek disimpan. 3 pelamar diberi tahu.');

        foreach ($aktif as $application) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $application->candidateProfile->user_id,
                'type' => 'perubahan_proyek',
                'message' => $this->pesan('deskripsi pekerjaan'),
                'related_type' => Project::class,
                'related_id' => $this->project->id,
                'is_read' => false,
            ]);
            $this->assertSame(1, Notification::where('user_id', $application->candidateProfile->user_id)->count());
        }
        foreach ($tidakAktif as $application) {
            $this->assertSame(0, Notification::where('user_id', $application->candidateProfile->user_id)->count());
        }
    }

    public function test_setiap_simpan_mengirim_satu_notifikasi_per_pelamar(): void
    {
        $application = $this->lamaran(ApplicationStatus::Pending);

        $this->simpan(['description' => 'Deskripsi versi kedua.'])->assertSessionHas('success', 'Perubahan proyek disimpan. 1 pelamar diberi tahu.');
        $this->simpan(['expected_output' => 'Hasil versi kedua.'])->assertSessionHas('success', 'Perubahan proyek disimpan. 1 pelamar diberi tahu.');
        $this->simpan([])->assertSessionHas('warning', 'Tidak ada perubahan yang disimpan.');

        $this->assertSame(2, Notification::where('user_id', $application->candidateProfile->user_id)->count());
    }

    public function test_kolom_berubah_disebut_sesuai_urutan(): void
    {
        $this->lamaran(ApplicationStatus::Pending);

        $this->simpan([
            'target_completion_date' => now()->addDays(45)->toDateString(),
            'application_deadline' => now()->addDays(14)->toDateString(),
            'expected_output' => 'Hasil baru.',
            'description' => 'Deskripsi baru.',
        ])->assertSessionHas('success');

        $this->assertSame(
            $this->pesan('deskripsi pekerjaan, hasil yang diharapkan, tenggat lamaran, target penyelesaian'),
            Notification::where('type', 'perubahan_proyek')->value('message')
        );
    }

    public function test_perubahan_non_material_tidak_mengirim_notifikasi(): void
    {
        $this->lamaran(ApplicationStatus::Pending);
        $this->lamaran(ApplicationStatus::Accepted);

        $this->simpan(['title' => 'Redesain Katalog Digital & Label Kemasan Edisi 2027', 'quota' => 3])
            ->assertRedirect(route('umkm.proyek.index'))
            ->assertSessionHas('success', 'Perubahan proyek disimpan.');

        $this->assertSame(0, $this->jumlahNotifikasi());
    }

    public function test_tanpa_pelamar_aktif_tidak_mengirim_notifikasi(): void
    {
        $this->lamaran(ApplicationStatus::Rejected);

        $this->simpan(['description' => 'Deskripsi baru.'])
            ->assertSessionHas('success', 'Perubahan proyek disimpan.');

        $this->assertSame(0, $this->jumlahNotifikasi());
    }

    public function test_validasi_gagal_tidak_mengirim_notifikasi_dan_tidak_menyimpan(): void
    {
        $this->lamaran(ApplicationStatus::Pending);
        $deskripsiAwal = $this->project->description;

        $this->simpan([
            'description' => 'Deskripsi baru.',
            'target_completion_date' => now()->addDays(5)->toDateString(),
        ])
            ->assertRedirect(route('umkm.proyek.perbarui', $this->project))
            ->assertSessionHasErrors(['target_completion_date' => 'Target penyelesaian harus setelah tenggat lamaran.']);

        $this->assertSame(0, $this->jumlahNotifikasi());
        $this->assertSame($deskripsiAwal, $this->project->fresh()->description);
    }

    public function test_umkm_lain_tidak_bisa_mengubah_dan_tidak_ada_notifikasi(): void
    {
        $this->lamaran(ApplicationStatus::Pending);
        $lain = $this->makeUmkm(['business_name' => 'Roti Andi']);

        $this->simpan(['description' => 'Deskripsi dari UMKM lain.'], $lain)->assertForbidden();

        $this->assertSame(0, $this->jumlahNotifikasi());
    }

    public function test_pesan_dipotong_maksimal_255_karakter(): void
    {
        $this->lamaran(ApplicationStatus::Pending);
        $judul = str_repeat('Katalog Kopi ', 10) . 'Nusantara';

        $this->simpan([
            'title' => $judul,
            'description' => 'Deskripsi baru.',
            'expected_output' => 'Hasil baru.',
            'application_deadline' => now()->addDays(14)->toDateString(),
            'target_completion_date' => now()->addDays(45)->toDateString(),
        ])->assertSessionHas('success');

        $message = Notification::where('type', 'perubahan_proyek')->value('message');
        $this->assertSame(255, mb_strlen($message));
        $this->assertStringStartsWith('Proyek ' . $judul . ' diperbarui oleh Kopi Nusantara: ', $message);
    }

    public function test_halaman_ubah_proyek_menampilkan_panel_pelamar_aktif(): void
    {
        $menunggu = $this->lamaran(ApplicationStatus::Pending);
        $ditolak = $this->lamaran(ApplicationStatus::Rejected);

        $this->actingAs($this->umkm)
            ->get(route('umkm.proyek.perbarui', $this->project))
            ->assertOk()
            ->assertSee('Pelamar yang Diberi Tahu')
            ->assertSee('Belum ada perubahan material. Pelamar tidak akan diberi tahu.')
            ->assertSee('1 pelamar akan diberi tahu setelah perubahan disimpan.')
            ->assertSee('dusk="penerima-' . $menunggu->id . '"', false)
            ->assertDontSee('dusk="penerima-' . $ditolak->id . '"', false);
    }
}
