<?php

namespace Tests\Browser\Malky;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Concerns\DataUjiProyekBrowser;
use Tests\Concerns\UsesDuskTestDatabase;
use Tests\DuskTestCase;

/**
 * Base class Dusk PBI-22 (Memperbarui Proyek yang Telah Dipublikasikan). File ini BUKAN test case.
 * Test case ada di folder PBI22, satu file untuk setiap TC-PBI22-001 sampai TC-PBI22-011.
 * Precondition dibuat dengan data tetap sesuai dokumen test case (Rina Kartika, Kopi Nusantara, pelamar Dimas, Salsa,
 * Fajar, dan Wulan). Langkah dilakukan seperti pengguna: masuk lewat halaman Masuk, berpindah halaman lewat menu dan tombol.
 */
abstract class UbahProyekDuskTestCase extends DuskTestCase
{
    use DataUjiProyekBrowser;
    use UsesDuskTestDatabase;

    protected const JUDUL = 'Redesain Katalog Digital & Label Kemasan Kopi Nusantara';

    protected const JUDUL_BARU = 'Redesain Katalog Digital & Label Kemasan Kopi Nusantara Edisi 2027';

    protected const DESKRIPSI = 'Kopi Nusantara membutuhkan desainer untuk memperbarui label kemasan tiga varian biji kopi (Arabika Gayo, Robusta Temanggung, Liberika Riau) dan menyusun katalog produk digital untuk reseller.';

    protected const DESKRIPSI_BARU = 'Kopi Nusantara membutuhkan desainer untuk memperbarui label kemasan tiga varian biji kopi (Arabika Gayo, Robusta Temanggung, Liberika Riau) dan menyusun katalog produk digital untuk reseller. Desainer juga menyiapkan 3 template unggahan Instagram untuk peluncuran katalog.';

    protected const HASIL = "Desain label kemasan 3 varian siap cetak (PDF dan AI)\nKatalog produk digital 8 halaman format PDF\nFile sumber Figma yang bisa diedit";

    protected const PESAN_LAMARAN = 'Halo, saya berpengalaman mendesain label kemasan UMKM dan tertarik membantu proyek ini.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataMaster();
    }

    // ------------------------------------------------------------------
    // Data precondition (nilai tetap sesuai dokumen test case)
    // ------------------------------------------------------------------

    /** Proyek Dipublikasikan milik Kopi Nusantara: tenggat hari ini + 7, target hari ini + 30, Rp2.500.000 dalam 2 termin. */
    protected function buatProyekTerbit(User $umkm, int $kuota = 2): Project
    {
        return $this->buatProyekAwal($umkm, [
            'title' => self::JUDUL,
            'description' => self::DESKRIPSI,
            'expected_output' => self::HASIL,
            'application_deadline' => now()->addDays(7)->toDateString(),
            'target_completion_date' => now()->addDays(30)->toDateString(),
            'quota' => $kuota,
            'total_compensation' => 2500000,
            'status' => ProjectStatus::Published,
            'published_at' => now()->subDays(2),
        ], [
            [1250000, 'Uang muka setelah kesepakatan kerja disetujui kedua pihak'],
            [1250000, 'Pelunasan setelah file desain final diserahkan dan disetujui'],
        ], ['Desain Kemasan', 'Figma']);
    }

    /**
     * Pelamar proyek. Bawaan: Dimas Menunggu Keputusan, Salsa Terpilih Sementara, Fajar Diterima, Wulan Ditolak.
     * Mengembalikan id lamaran => status.
     */
    protected function buatPelamar(Project $project, ?array $daftar = null): array
    {
        $daftar ??= [
            'Dimas Pratama' => ['dimas@kandidat.test', ApplicationStatus::Pending],
            'Salsa Nabila' => ['salsa@kandidat.test', ApplicationStatus::Shortlisted],
            'Fajar Ramadhan' => ['fajar@kandidat.test', ApplicationStatus::Accepted],
            'Wulan Sari' => ['wulan@kandidat.test', ApplicationStatus::Rejected],
        ];

        $hasil = [];
        foreach ($daftar as $nama => [$email, $status]) {
            $application = Application::create([
                'project_id' => $project->id,
                'candidate_profile_id' => $this->buatKandidat($nama, $email)->candidateProfile->id,
                'message' => self::PESAN_LAMARAN,
                'status' => $status,
            ]);
            $hasil[$application->id] = $status;
        }

        return $hasil;
    }

    /** Akun kandidat dengan profil lengkap dan keterampilan Desain Kemasan. */
    protected function buatKandidat(string $nama, string $email): User
    {
        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => $this->kataSandiUji(),
            'role' => UserRole::Kandidat,
        ]);

        $profil = $user->candidateProfile()->create([
            'full_name' => $nama,
            'headline' => 'Desainer grafis dan kemasan',
            'university' => 'Telkom University',
            'major' => 'S1 Desain Komunikasi Visual',
            'city' => 'Kota Bandung',
            'summary' => 'Mahasiswa DKV yang fokus pada desain kemasan produk UMKM.',
        ]);
        $profil->skills()->sync([$this->keterampilan('Desain Kemasan')->id]);

        return $user;
    }

    // ------------------------------------------------------------------
    // Langkah di browser
    // ------------------------------------------------------------------

    /** Klik menu Proyek Saya lalu tombol Ubah Proyek pada kartu proyek. */
    protected function bukaUbahProyek(Browser $browser, Project $project): Browser
    {
        return $this->bukaProyekSaya($browser)
            ->clickAndWaitForReload('@ubah-proyek-' . $project->id)
            ->assertPathIs("/umkm/proyek/{$project->id}/perbarui")
            ->assertSee('Ubah Proyek');
    }

    /** Klik Keluar di sidebar. */
    protected function keluar(Browser $browser): Browser
    {
        return $browser->press('Keluar')->waitForLocation('/');
    }

    /** Kolom tanggal diisi lewat JavaScript lalu event change dikirim agar penanda perubahan ikut diperbarui. */
    protected function isiTanggal(Browser $browser, string $id, Carbon $tanggal): Browser
    {
        $browser->script(
            "const el = document.getElementById('{$id}'); el.value = '{$tanggal->toDateString()}';"
            . "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );

        return $browser;
    }

    protected function tanggalIndonesia(Carbon $tanggal): string
    {
        return $tanggal->locale('id')->translatedFormat('j M Y');
    }

    /** Status setiap pelamar di Seleksi Kandidat sama dengan precondition. */
    protected function assertStatusPelamar(Browser $browser, array $pelamar): void
    {
        $browser->assertPathIs('/umkm/seleksi');

        foreach ($pelamar as $id => $status) {
            $browser->assertSeeIn('@status-pelamar-' . $id, $status->label());
        }
    }
}
