<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Notifikasi ke kandidat saat UMKM menerima atau menolak lamarannya.
 */
class NotifikasiKeputusanLamaranTest extends TestCase
{
    use RefreshDatabase;

    private User $umkm;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->umkm = User::create([
            'name' => 'Rina', 'email' => 'rina@kopinusantara.test', 'password' => bcrypt('password'), 'role' => UserRole::Umkm,
        ]);
        $profile = $this->umkm->umkmProfile()->create([
            'business_name' => 'Kopi Nusantara', 'description' => 'Usaha kopi', 'business_field' => 'Kuliner',
            'contact_phone' => '0812', 'city' => 'Bandung', 'address' => 'Jl. Braga 1',
            'verification_status' => VerificationStatus::Verified,
        ]);
        $category = Category::create(['name' => 'Desain', 'is_active' => true]);
        $this->project = $profile->projects()->create([
            'category_id' => $category->id, 'title' => 'Redesain Katalog',
            'description' => 'Deskripsi', 'expected_output' => 'Hasil', 'application_deadline' => now()->addDays(10),
            'target_completion_date' => now()->addDays(30), 'quota' => 2, 'total_compensation' => 1000000,
            'status' => ProjectStatus::Published, 'published_at' => now(),
        ]);
    }

    public function test_kandidat_mendapat_notifikasi_saat_lamaran_diterima(): void
    {
        [$kandidat, $application] = $this->lamar('fajar@proyekkita.test');

        $this->actingAs($this->umkm)
            ->post(route('umkm.seleksi.keputusan', $application), ['keputusan' => 'accept'])
            ->assertSessionHasNoErrors();

        $notifikasi = Notification::where('user_id', $kandidat->id)->sole();
        $this->assertSame('status_lamaran', $notifikasi->type);
        $this->assertSame('Selamat, lamaran Anda untuk proyek Redesain Katalog diterima.', $notifikasi->message);
        $this->assertSame('application', $notifikasi->related_type);
        $this->assertSame($application->id, (int) $notifikasi->related_id);
        $this->assertFalse((bool) $notifikasi->is_read);
    }

    public function test_kandidat_mendapat_notifikasi_dengan_catatan_saat_lamaran_ditolak(): void
    {
        [$kandidat, $application] = $this->lamar('fajar@proyekkita.test');

        $this->actingAs($this->umkm)
            ->post(route('umkm.seleksi.keputusan', $application), ['keputusan' => 'reject', 'catatan' => 'Portofolio belum sesuai'])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Lamaran Anda untuk proyek Redesain Katalog ditolak. Catatan: Portofolio belum sesuai',
            Notification::where('user_id', $kandidat->id)->sole()->message
        );
    }

    public function test_terpilih_sementara_tidak_mengirim_notifikasi(): void
    {
        [$kandidat, $application] = $this->lamar('fajar@proyekkita.test');

        $this->actingAs($this->umkm)
            ->post(route('umkm.seleksi.keputusan', $application), ['keputusan' => 'shortlist'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Notification::where('user_id', $kandidat->id)->count());
    }

    public function test_keputusan_yang_ditolak_sistem_tidak_mengirim_notifikasi(): void
    {
        [$kandidat, $application] = $this->lamar('fajar@proyekkita.test', ApplicationStatus::Rejected);

        $this->actingAs($this->umkm)
            ->post(route('umkm.seleksi.keputusan', $application), ['keputusan' => 'accept']);

        $this->assertSame(0, Notification::where('user_id', $kandidat->id)->count());
    }

    public function test_kandidat_melihat_notifikasi_di_halaman_notifikasi(): void
    {
        [$kandidat, $application] = $this->lamar('fajar@proyekkita.test');

        $this->actingAs($this->umkm)
            ->post(route('umkm.seleksi.keputusan', $application), ['keputusan' => 'accept']);

        $this->actingAs($kandidat)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Selamat, lamaran Anda untuk proyek Redesain Katalog diterima.');
    }

    /** @return array{0: User, 1: Application} */
    private function lamar(string $email, ApplicationStatus $status = ApplicationStatus::Pending): array
    {
        $kandidat = User::create(['name' => 'Fajar', 'email' => $email, 'password' => bcrypt('password'), 'role' => UserRole::Kandidat]);
        $profile = $kandidat->candidateProfile()->create([
            'full_name' => 'Fajar Pratama', 'headline' => 'Desainer', 'university' => 'Universitas Demo',
            'major' => 'DKV', 'city' => 'Bandung', 'summary' => 'Ringkasan',
        ]);

        $application = Application::create([
            'project_id' => $this->project->id, 'candidate_profile_id' => $profile->id, 'message' => 'Saya tertarik', 'status' => $status,
        ]);

        return [$kandidat, $application];
    }
}
