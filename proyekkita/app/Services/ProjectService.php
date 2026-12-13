<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Collection;


class ProjectService
{
    /** Status proyek yang masih boleh diubah sebagai draf. */
    public const EDITABLE = [ProjectStatus::Draft, ProjectStatus::RevisionRequested];

    /** Membuat draf baru, atau memperbarui draf yang sudah ada kalau $project diisi. */
    public function saveDraft(UmkmProfile $umkm, array $data, ?Project $project = null): Project
    {
        return DB::transaction(function () use ($umkm, $data, $project) {
            $project ??= new Project([
                'umkm_profile_id' => $umkm->id,
                'status' => ProjectStatus::Draft,
            ]);

            $project->fill(Arr::except($data, ['skills', 'payment_method', 'terms']))->save();
            $project->skills()->sync($data['skills']);
            $this->syncPaymentTerms($project, $data['terms']);

            return $project;
        });
    }

        /** [PBI-22] Kolom yang boleh diubah setelah proyek dipublikasikan. Kompensasi dan termin dikunci. */
    public const PUBLISHED_FIELDS = [
        'title', 'category_id', 'description', 'expected_output',
        'application_deadline', 'target_completion_date', 'quota',
    ];

        /** [PBI-42] Kolom material dan namanya di pesan notifikasi, sesuai urutan di pesan. */
    public const MATERIAL_FIELDS = [
        'description' => 'deskripsi pekerjaan',
        'expected_output' => 'hasil yang diharapkan',
        'application_deadline' => 'tenggat lamaran',
        'target_completion_date' => 'target penyelesaian',
    ];

    /** [PBI-42] Status lamaran yang dianggap pelamar aktif dan diberi tahu saat ada perubahan material. */
    public const ACTIVE_APPLICATION_STATUSES = [
        ApplicationStatus::Pending,
        ApplicationStatus::Shortlisted,
        ApplicationStatus::Accepted,
    ];

    /**
     * [PBI-22] Menyimpan perubahan proyek yang sudah dipublikasikan.
     * Status, published_at, kompensasi, termin, dan lamaran tidak disentuh.
     * [PBI-42] Kalau ada kolom material yang berubah, pelamar aktif diberi tahu di transaksi yang sama.
     * Mengembalikan null kalau tidak ada kolom yang berubah (tidak ada yang disimpan),
     * atau jumlah pelamar yang diberi tahu kalau perubahan disimpan.
     */
    public function updatePublished(Project $project, array $data): ?int
    {
        return DB::transaction(function () use ($project, $data) {
            $project->fill(Arr::only($data, self::PUBLISHED_FIELDS));

            $oldSkills = $project->skills()->pluck('skills.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $newSkills = collect($data['skills'])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

            if (! $project->isDirty() && $oldSkills === $newSkills) {
                return null;
            }

            // [PBI-42] Dicatat sebelum save, karena setelah save isDirty() kembali false.
            $materialLabels = collect(self::MATERIAL_FIELDS)
                ->filter(fn (string $label, string $field) => $project->isDirty($field))
                ->values()
                ->all();

            $project->save();
            $project->skills()->sync($newSkills);

            return $materialLabels ? $this->notifyMaterialChange($project, $materialLabels) : 0;
        });
    }

    /** [PBI-42] Pelamar aktif proyek beserta profil dan akunnya. */
    public function activeApplications(Project $project): Collection
    {
        return $project->applications()
            ->whereIn('status', array_map(fn (ApplicationStatus $status) => $status->value, self::ACTIVE_APPLICATION_STATUSES))
            ->with('candidateProfile.user:id,name')
            ->orderBy('id')
            ->get();
    }

    /** [PBI-42] Isi notifikasi perubahan material, dipotong maksimal 255 karakter sesuai kolom message. */
    public function materialChangeMessage(Project $project, array $materialLabels): string
    {
        $project->loadMissing('umkmProfile');

        return mb_substr(
            "Proyek {$project->title} diperbarui oleh {$project->umkmProfile->business_name}: "
                . implode(', ', $materialLabels) . '. Buka detail proyek untuk melihat perubahan.',
            0,
            255
        );
    }

    /** [PBI-42] Satu notifikasi untuk setiap pelamar aktif. Mengembalikan jumlah pelamar yang diberi tahu. */
    private function notifyMaterialChange(Project $project, array $materialLabels): int
    {
        $message = $this->materialChangeMessage($project, $materialLabels);

        $userIds = $this->activeApplications($project)
            ->pluck('candidateProfile.user_id')
            ->filter()
            ->unique();

        foreach ($userIds as $userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'perubahan_proyek',
                'message' => $message,
                'related_type' => Project::class,
                'related_id' => $project->id,
                'is_read' => false,
            ]);
        }

        return $userIds->count();
    }

        /** [PBI-23] Pilihan alasan penutupan proyek (mockup 4.5.21). */
    public const CLOSE_REASONS = [
        'Kuota kandidat sudah terpenuhi',
        'Kebutuhan proyek sudah terpenuhi',
        'Proyek dibatalkan oleh UMKM',
        'Tidak ada pelamar yang sesuai',
    ];

    /**
     * [PBI-23] Menutup proyek Dipublikasikan dan memberi tahu pelamar yang belum diputuskan.
     * Mengembalikan jumlah pelamar yang diberi tahu, atau null kalau proyek sudah tidak berstatus Dipublikasikan.
     */
    public function close(Project $project, string $reason): ?int
    {
        return DB::transaction(function () use ($project, $reason) {
            // BR-08: status hanya diubah kalau masih published, jadi penutupan ganda tidak mengirim notifikasi dua kali.
            $updated = Project::whereKey($project->id)
                ->where('status', ProjectStatus::Published->value)
                ->update(['status' => ProjectStatus::Closed->value]);

            if ($updated === 0) {
                return null;
            }

            $project->loadMissing('umkmProfile');
            $message = mb_substr(
                "Proyek {$project->title} sudah ditutup oleh {$project->umkmProfile->business_name} dan tidak menerima lamaran baru. Alasan: {$reason}.",
                0,
                255
            );

            // BR-07: hanya pelamar Menunggu Keputusan dan Terpilih Sementara, masing-masing satu notifikasi.
            $userIds = $project->applications()
                ->whereIn('status', [ApplicationStatus::Pending->value, ApplicationStatus::Shortlisted->value])
                ->with('candidateProfile:id,user_id')
                ->get()
                ->pluck('candidateProfile.user_id')
                ->filter()
                ->unique();

            foreach ($userIds as $userId) {
                Notification::create([
                    'user_id' => $userId,
                    'type' => 'proyek',
                    'message' => $message,
                    'related_type' => Project::class,
                    'related_id' => $project->id,
                    'is_read' => false,
                ]);
            }

            return $userIds->count();
        });
    }
    /**
     * Mengganti seluruh termin proyek dengan termin dari form, bernomor urut mulai 1.
     */
    public function syncPaymentTerms(Project $project, array $terms): void
    {
        $project->paymentTerms()->delete();

        foreach (array_values($terms) as $i => $term) {
            $project->paymentTerms()->create([
                'term_number' => $i + 1,
                'amount' => $term['amount'],
                'condition' => $term['condition'],
            ]);
        }
    }

    /**
     * Syarat pengajuan moderasi beserta status terpenuhi atau belum.
     * Dipakai untuk panel Syarat Pengajuan dan diperiksa ulang saat proyek diajukan.
     *
     * @return array<string, array{label: string, ok: bool, note: string}>
     */
    public function submissionChecks(Project $project): array
    {
        $project->loadMissing('umkmProfile', 'skills', 'paymentTerms');

        $umkm = $project->umkmProfile;
        $deadline = $project->application_deadline;
        $target = $project->target_completion_date;
        $termTotal = (float) $project->paymentTerms->sum('amount');
        $date = fn ($value) => $value ? $value->locale('id')->translatedFormat('d M Y') : '-';

        $requiredFields = [
            filled($project->title),
            filled($project->category_id),
            $project->skills->isNotEmpty(),
            filled($project->description),
            filled($project->expected_output),
            filled($deadline),
            filled($target),
            $project->quota > 0,
            $project->total_compensation > 0,
        ];
        $filledCount = count(array_filter($requiredFields));

        return [
            'verified' => [
                'label' => 'Akun UMKM sudah terverifikasi',
                'ok' => $umkm->isVerified(),
                'note' => $umkm->isVerified()
                    ? ($umkm->verified_at ? 'Terverifikasi sejak ' . $date($umkm->verified_at) : 'Terverifikasi')
                    : 'Menunggu verifikasi admin',
            ],
            'complete' => [
                'label' => 'Semua kolom wajib terisi',
                'ok' => $filledCount === count($requiredFields),
                'note' => $filledCount . ' dari ' . count($requiredFields) . ' kolom',
            ],
            'deadline' => [
                'label' => 'Tenggat lamaran setelah hari ini',
                'ok' => $deadline !== null && $deadline->isAfter(today()),
                'note' => $date($deadline),
            ],
            'target' => [
                'label' => 'Target penyelesaian setelah tenggat lamaran',
                'ok' => $deadline !== null && $target !== null && $target->isAfter($deadline),
                'note' => $date($target),
            ],
            'terms' => [
                'label' => 'Total termin sama dengan total kompensasi',
                'ok' => $project->paymentTerms->isNotEmpty() && round($termTotal, 2) === round((float) $project->total_compensation, 2),
                'note' => 'Rp' . number_format($termTotal, 0, ',', '.'),
            ],
        ];
    }

    /**
     * Mengajukan proyek ke admin: status menjadi Menunggu Moderasi dan setiap admin mendapat notifikasi.
     *
     * @throws ValidationException jika proyek sudah diajukan atau syarat pengajuan belum terpenuhi
     */
    public function submitForModeration(Project $project): void
    {
        if (! in_array($project->status, self::EDITABLE, true)) {
            throw ValidationException::withMessages(['ajukan' => 'Proyek ini sudah diajukan atau sudah diproses admin.']);
        }

        $unmet = collect($this->submissionChecks($project))->reject(fn (array $check) => $check['ok']);

        if ($unmet->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ajukan' => 'Syarat pengajuan belum terpenuhi: ' . $unmet->pluck('label')->implode(', ') . '.',
            ]);
        }

        DB::transaction(function () use ($project) {
            // Status hanya diubah jika masih draf atau perlu perbaikan, sehingga double click tidak mengirim notifikasi dua kali.
            $updated = Project::whereKey($project->id)
                ->whereIn('status', array_map(fn (ProjectStatus $status) => $status->value, self::EDITABLE))
                ->update(['status' => ProjectStatus::PendingReview->value]);

            if ($updated === 0) {
                throw ValidationException::withMessages(['ajukan' => 'Proyek ini sudah diajukan atau sudah diproses admin.']);
            }

            $project->status = ProjectStatus::PendingReview;

            User::where('role', UserRole::Admin->value)->pluck('id')->each(fn (int $adminId) => Notification::create([
                'user_id' => $adminId,
                'type' => 'proyek',
                'message' => "Proyek baru menunggu moderasi: {$project->title}",
                'related_type' => Project::class,
                'related_id' => $project->id,
            ]));
        });
    }
}
