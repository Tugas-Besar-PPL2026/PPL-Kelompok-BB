<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Models\Application;
use App\Models\Category;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * PBI-22 - Memperbarui proyek yang telah dipublikasikan: simpan perubahan, kompensasi terkunci, batas kuota,
 * aturan tenggat, tanpa perubahan, dan hak akses.
 */
class UbahProyekTerbitTest extends TestCase
{
    use RefreshDatabase, UsesInMemoryDatabase, BuildsApplicationScenario;

    private User $umkm;

    private Project $project;

    private Skill $figma;

    protected function setUp(): void
    {
        parent::setUp();

        $this->umkm = $this->makeUmkm();
        $this->project = $this->makeProject([], $this->umkm->umkmProfile);
        $this->figma = $this->project->skills()->first();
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

    private function lamaran(ApplicationStatus $status): Application
    {
        return Application::create([
            'project_id' => $this->project->id,
            'candidate_profile_id' => $this->makeKandidat()->candidateProfile->id,
            'message' => $this->validMessage(),
            'status' => $status,
        ]);
    }

    public function test_halaman_ubah_proyek_menampilkan_data_dan_kompensasi_terkunci(): void
    {
        $this->actingAs($this->umkm)
            ->get(route('umkm.proyek.perbarui', $this->project))
            ->assertOk()
            ->assertSee('Ubah Proyek')
            ->assertSee('Redesain Katalog Digital &amp; Label Kemasan', false)
            ->assertSee('Rp2.500.000 &middot; 2 termin', false)
            ->assertDontSee('name="total_compensation"', false)
            ->assertDontSee('name="terms[', false);
    }

    public function test_umkm_menyimpan_perubahan_dan_status_tetap_dipublikasikan(): void
    {
        $copywriting = Skill::create(['name' => 'Copywriting']);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload([
                'title' => 'Redesain Katalog Digital & Label Kemasan Edisi 2027',
                'quota' => 3,
                'skills' => [$this->figma->id, $copywriting->id],
            ]))
            ->assertRedirect(route('umkm.proyek.index'))
            ->assertSessionHas('success', 'Perubahan proyek disimpan.');

        $p = $this->project->fresh('skills');
        $this->assertSame('Redesain Katalog Digital & Label Kemasan Edisi 2027', $p->title);
        $this->assertSame(3, $p->quota);
        $this->assertSame(ProjectStatus::Published, $p->status);
        $this->assertEqualsCanonicalizing([$this->figma->id, $copywriting->id], $p->skills->pluck('id')->all());
    }

    public function test_kompensasi_dan_termin_yang_ikut_terkirim_diabaikan(): void
    {
        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload([
                'title' => 'Judul Baru',
                'total_compensation' => 100,
                'terms' => [['amount' => 100, 'condition' => 'Lunas']],
            ]))
            ->assertRedirect(route('umkm.proyek.index'));

        $p = $this->project->fresh('paymentTerms');
        $this->assertEquals(2500000, (float) $p->total_compensation);
        $this->assertCount(2, $p->paymentTerms);
    }

    public function test_lamaran_tidak_berubah_setelah_proyek_diubah(): void
    {
        $pending = $this->lamaran(ApplicationStatus::Pending);
        $accepted = $this->lamaran(ApplicationStatus::Accepted);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['description' => 'Deskripsi baru yang lebih lengkap.']))
            ->assertRedirect(route('umkm.proyek.index'));

        $this->assertSame(ApplicationStatus::Pending, $pending->fresh()->status);
        $this->assertSame(ApplicationStatus::Accepted, $accepted->fresh()->status);
        $this->assertSame(2, $this->project->applications()->count());
    }

    public function test_kolom_wajib_kosong_ditolak(): void
    {
        $this->actingAs($this->umkm)
            ->from(route('umkm.proyek.perbarui', $this->project))
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['title' => '', 'description' => '']))
            ->assertRedirect(route('umkm.proyek.perbarui', $this->project))
            ->assertSessionHasErrors(['title' => 'Judul proyek wajib diisi.', 'description' => 'Deskripsi pekerjaan wajib diisi.']);

        $this->assertSame('Redesain Katalog Digital & Label Kemasan', $this->project->fresh()->title);
    }

    public function test_tenggat_diubah_ke_hari_ini_dan_target_sama_dengan_tenggat_ditolak(): void
    {
        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload([
                'application_deadline' => now()->toDateString(),
                'target_completion_date' => now()->toDateString(),
            ]))
            ->assertSessionHasErrors([
                'application_deadline' => 'Tenggat lamaran paling cepat besok.',
                'target_completion_date' => 'Target penyelesaian harus setelah tenggat lamaran.',
            ]);
    }

    public function test_tenggat_lama_yang_sudah_lewat_tetap_bisa_disimpan_kalau_tidak_diubah(): void
    {
        $this->project->update(['application_deadline' => now()->subDay()->toDateString()]);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['title' => 'Judul Baru']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('umkm.proyek.index'));
    }

    public function test_kuota_tidak_boleh_kurang_dari_kandidat_diterima_tetapi_boleh_sama(): void
    {
        $this->project->update(['quota' => 3]);
        $this->lamaran(ApplicationStatus::Accepted);
        $this->lamaran(ApplicationStatus::Accepted);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['quota' => 1]))
            ->assertSessionHasErrors(['quota' => 'Kuota tidak boleh kurang dari jumlah kandidat yang sudah diterima (2 orang).']);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['quota' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->project->fresh()->quota);
    }

    public function test_tanpa_perubahan_tidak_menyimpan_apa_pun(): void
    {
        $this->actingAs($this->umkm)
            ->from(route('umkm.proyek.perbarui', $this->project))
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload())
            ->assertRedirect(route('umkm.proyek.perbarui', $this->project))
            ->assertSessionHas('warning', 'Tidak ada perubahan yang disimpan.');
    }

    public function test_tombol_ubah_proyek_hanya_di_kartu_dipublikasikan(): void
    {
        $draf = $this->makeProject(['title' => 'Foto Produk Katalog Kopi Gayo', 'status' => ProjectStatus::Draft, 'published_at' => null], $this->umkm->umkmProfile);

        $this->actingAs($this->umkm)
            ->get(route('umkm.proyek.index'))
            ->assertOk()
            ->assertSee('dusk="ubah-proyek-' . $this->project->id . '"', false)
            ->assertDontSee('dusk="ubah-proyek-' . $draf->id . '"', false);
    }

    public function test_umkm_lain_ditolak(): void
    {
        $lain = $this->makeUmkm();

        $this->actingAs($lain)->get(route('umkm.proyek.perbarui', $this->project))->assertForbidden();
        $this->actingAs($lain)->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['title' => 'Dibajak']))->assertForbidden();
        $this->assertSame('Redesain Katalog Digital & Label Kemasan', $this->project->fresh()->title);
    }

    public function test_proyek_selain_dipublikasikan_ditolak(): void
    {
        foreach ([ProjectStatus::Draft, ProjectStatus::PendingReview, ProjectStatus::Closed] as $status) {
            $this->project->update(['status' => $status]);

            $this->actingAs($this->umkm)->get(route('umkm.proyek.perbarui', $this->project))->assertForbidden();
            $this->actingAs($this->umkm)->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['title' => 'X']))->assertForbidden();
        }
    }

    public function test_kategori_nonaktif_ditolak(): void
    {
        $lama = Category::create(['name' => 'Kategori Lama', 'is_active' => false]);

        $this->actingAs($this->umkm)
            ->put(route('umkm.proyek.perbarui.simpan', $this->project), $this->payload(['category_id' => $lama->id]))
            ->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak tersedia.']);
    }
}
