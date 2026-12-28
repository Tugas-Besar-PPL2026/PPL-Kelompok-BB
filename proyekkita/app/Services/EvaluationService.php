<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Evaluation;
use App\Support\AgreementHeader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * [PBI-37 / PBI-38] Bagian yang sama di evaluasi kandidat oleh UMKM dan evaluasi UMKM oleh kandidat:
 * evaluasi yang sudah diberikan, ringkasan baris kesepakatan, dan rata-rata penilaian.
 */
class EvaluationService
{
    /** Evaluasi yang sudah diberikan pengguna ini untuk kesepakatan tersebut, atau null. */
    public function given(int $agreementId, int$reviewerId): ?Evaluation
    {
        return Evaluation::query()
            ->where('agreement_id', $agreementId)
            ->where('reviewer_id', $reviewerId)
            ->first();
    }

    /** Kesepakatan berstatus Selesai. */
    public function isCompleted(Agreement $agreement): bool
    {
        return $agreement->status === AgreementStatus::Completed;
    }

    /** [PBI-37] Kesepakatan pada proyek milik UMKM ini, terbaru di atas. */
    public function umkmAgreements(int $umkmUserId): Builder
    {
        return Agreement::with(['application.project', 'application.candidateProfile'])
            ->whereHas('application.project.umkmProfile', fn ($query) => $query->where('user_id',$umkmUserId))
            ->latest('id');
    }

    /**
     * [PBI-37] Baris daftar evaluasi UMKM.
     * Jika $except diisi dan$excludeExcept true, kesepakatan tersebut dikecualikan.
     */
    public function umkmRows(int $umkmUserId, ?Agreement $except = null, bool$excludeExcept = true): Collection
    {
        $query = $this->umkmAgreements($umkmUserId);

        if ($except !== null) {
            if ($excludeExcept) {
                $query->where('id', '!=',$except->id);
            }
            $query->take(5);
        }

        return $query->get()->map(fn (Agreement $item) =>$this->umkmRow($item,$umkmUserId));
    }

    /** [PBI-37] Satu baris daftar evaluasi UMKM: kandidat, judul proyek, status selesai, dan evaluasi yang sudah diberikan. */
    public function umkmRow(Agreement $agreement, int$reviewerId): array
    {
        $evaluation =$this->given($agreement->id,$reviewerId);

        return [
            'agreement' => $agreement,
            'candidate_name' => AgreementHeader::party($agreement, false)['name'],
            'project_title' => $agreement->application?->project?->title ?? 'Proyek UMKM',
            'is_completed' => $this->isCompleted($agreement),
            'evaluation' => $evaluation,
            'rating' => $evaluation?->rating,
        ];
    }

    /** [PBI-38] Rata-rata (1 desimal) dan jumlah evaluasi yang diterima pengguna ini. */
    public function stats(?int $revieweeId): array
    {
        if (! $revieweeId) {
            return ['average' => 0, 'count' => 0];
        }

        $query = Evaluation::query()->where('reviewee_id',$revieweeId);
        $count = (clone$query)->count();

        return ['average' => $count > 0 ? round((float) (clone $query)->avg('rating'), 1) : 0, 'count' =>$count];
    }
}