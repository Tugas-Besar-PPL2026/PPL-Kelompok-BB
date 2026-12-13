<?php

namespace Tests\Concerns;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Agreement;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use Laravel\Dusk\Browser;

trait MembuatDataEvaluasi
{
    /** @return array{0: User, 1: CandidateProfile} */
    protected function buatKandidat(string $nama = 'Maddie Elordi'): array
    {
        $user = User::factory()->create(['role' => UserRole::Kandidat, 'name' => $nama]);

        $profil = CandidateProfile::create([
            'user_id'    => $user->id,
            'full_name'  => $nama,
            'headline'   => 'Mahasiswi Sistem Informasi',
            'university' => 'Telkom University',
            'major'      => 'S1 Sistem Informasi',
            'city'       => 'Bandung',
            'summary'    => 'Mahasiswi dengan minat pada pemasaran digital dan konten.',
        ]);

        return [$user, $profil];
    }

    /** @return array{0: User, 1: UmkmProfile} */
    protected function buatUmkm(string $namaUsaha = 'Sweet Crumbs Bakery'): array
    {
        $user = User::factory()->create(['role' => UserRole::Umkm, 'name' => $namaUsaha]);

        $profil = UmkmProfile::create([
            'user_id'             => $user->id,
            'business_name'       => $namaUsaha,
            'business_field'      => 'Kuliner & Minuman',
            'description'         => 'Toko roti dan kue.',
            'contact_phone'       => '081234567890',
            'city'                => 'Bandung',
            'address'             => 'Jl. Buah Batu No. 125',
            'nib'                 => '1234567890123',
            'verification_status' => VerificationStatus::Verified,
            'verified_at'         => now(),
        ]);

        return [$user, $profil];
    }

    /** Membuat Project -> Application -> Agreement (Selesai) -> Evaluation dengan rating tertentu. */
    protected function buatEvaluasiSelesai(
        User $umkmUser,
        UmkmProfile $umkmProfile,
        User $kandidatUser,
        CandidateProfile $kandidatProfil,
        int $rating,
        string $judul
    ): Evaluation {
        $kategori = Category::first() ?? Category::create([
            'name'      => 'Pemasaran & Konten',
            'is_active' => true,
        ]);

        $project = Project::create([
            'umkm_profile_id'        => $umkmProfile->id,
            'category_id'            => $kategori->id,
            'title'                  => $judul,
            'description'            => 'Deskripsi proyek',
            'expected_output'        => 'Output proyek',
            'application_deadline'   => now()->addDays(2)->toDateString(),
            'target_completion_date' => now()->addDays(5)->toDateString(),
            'quota'                  => 1,
            'total_compensation'     => 500000,
            'status'                 => ProjectStatus::Published,
            'published_at'           => now(),
        ]);

        $application = Application::create([
            'project_id'           => $project->id,
            'candidate_profile_id' => $kandidatProfil->id,
            'message'              => 'Lamaran',
            'status'               => ApplicationStatus::Accepted,
        ]);

        $agreement = Agreement::create([
            'application_id'     => $application->id,
            'scope'              => 'Lingkup kerja',
            'deliverables'       => 'Hasil kerja',
            'deadline'           => now()->addDays(5)->toDateString(),
            'total_compensation' => 500000,
            'revision_limit'     => 2,
            'status'             => AgreementStatus::Completed,
            'sent_at'            => now(),
            'approved_at'        => now(),
        ]);

        return Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id'  => $umkmUser->id,
            'reviewee_id'  => $kandidatUser->id,
            'rating'       => $rating,
            'comment'      => "Komentar rating {$rating}",
        ]);
    }

    /** Data persis seperti mockup Riwayat Pengalaman Kerja: 4 proyek selesai, 4 evaluasi diterima, 4 evaluasi diberikan. */
    protected function buatRiwayatMockup(User $kandidat, CandidateProfile $profil): void
    {
        $kategori = Category::first() ?? Category::create([
            'name'      => 'Pemasaran & Konten',
            'is_active' => true,
        ]);

        $data = [
            ['umkm' => 'Kopi Nusantara', 'judul' => 'Redesain Katalog Digital & Label Kemasan', 'selesai' => '2026-12-01', 'rating' => 5,
             'komentar' => 'Desain rapi dan file siap cetak tanpa kendala di percetakan. Komunikatif, revisi dikerjakan cepat dan tepat sasaran.',
             'given' => 5, 'givenKomentar' => 'Brief jelas dan pembayaran tepat waktu.'],
            ['umkm' => 'Dapur Mak Ijah', 'judul' => 'Desain Kemasan Keripik Tempe', 'selesai' => '2026-09-30', 'rating' => 5,
             'komentar' => 'Hasil kemasan menarik dan sesuai karakter produk.',
             'given' => 5, 'givenKomentar' => 'Komunikasi lancar.'],
            ['umkm' => 'Kedai Seduh Nusa', 'judul' => 'Feed Instagram Promo Kemerdekaan', 'selesai' => '2026-08-16', 'rating' => 4,
             'komentar' => 'Desain bagus, satu konten sedikit terlambat.',
             'given' => 4, 'givenKomentar' => 'Revisi cukup banyak tapi masih wajar.'],
            ['umkm' => 'Rajut Mama Ani', 'judul' => 'Logo dan Kartu Nama Usaha', 'selesai' => '2026-06-28', 'rating' => 5,
             'komentar' => 'Sangat membantu dan sabar mengikuti masukan.',
             'given' => 5, 'givenKomentar' => 'Pemilik usaha ramah dan terbuka.'],
        ];

        foreach ($data as $d) {
            [$umkmUser, $umkmProfil] = $this->buatUmkm($d['umkm']);

            $project = Project::create([
                'umkm_profile_id'        => $umkmProfil->id,
                'category_id'            => $kategori->id,
                'title'                  => $d['judul'],
                'description'            => 'Deskripsi proyek',
                'expected_output'        => 'Output proyek',
                'application_deadline'   => now()->addDays(2)->toDateString(),
                'target_completion_date' => now()->addDays(5)->toDateString(),
                'quota'                  => 1,
                'total_compensation'     => 500000,
                'status'                 => ProjectStatus::Published,
                'published_at'           => now(),
            ]);

            $application = Application::create([
                'project_id'           => $project->id,
                'candidate_profile_id' => $profil->id,
                'message'              => 'Lamaran',
                'status'               => ApplicationStatus::Accepted,
            ]);

            $agreement = Agreement::create([
                'application_id'     => $application->id,
                'scope'              => 'Lingkup kerja',
                'deliverables'       => 'Hasil kerja',
                'deadline'           => $d['selesai'],
                'total_compensation' => 500000,
                'revision_limit'     => 2,
                'status'             => AgreementStatus::Completed,
                'sent_at'            => now(),
                'approved_at'        => now(),
            ]);

            // Evaluasi diterima kandidat dari UMKM
            Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id'  => $umkmUser->id,
                'reviewee_id'  => $kandidat->id,
                'rating'       => $d['rating'],
                'comment'      => $d['komentar'],
            ]);

            // Evaluasi yang diberikan kandidat ke UMKM (tab "Evaluasi yang Saya Berikan")
            Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id'  => $kandidat->id,
                'reviewee_id'  => $umkmUser->id,
                'rating'       => $d['given'],
                'comment'      => $d['givenKomentar'],
            ]);
        }
    }

    /** DEBUG sementara: cetak teks halaman ke terminal. Hapus pemanggilannya kalau sudah beres. */
    protected function dumpHalaman(Browser $browser): void
    {
        dump('URL: '.$browser->driver->getCurrentURL());
        dump(mb_substr($browser->driver->executeScript('return document.body.innerText;'), 0, 1500));
    }
}