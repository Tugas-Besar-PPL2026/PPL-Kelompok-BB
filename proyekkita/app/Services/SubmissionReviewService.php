<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Exceptions\SubmissionReviewNotAllowedException;
use App\Models\Agreement;
use App\Models\RevisionRequest;
use App\Models\Submission;
use App\Support\AgreementHeader;
use App\Support\SubmissionPresenter;
use App\Support\SubmissionReviewMessages;
use Illuminate\Support\Facades\DB;

/**
 * [PBI-32 / FR-15] UMKM meninjau hasil pekerjaan: menyetujui atau meminta revisi.
 *
 * Aturan saat keputusan disimpan:
 * 1. Kesepakatan berstatus Aktif.
 * 2. Ada versi terakhir berstatus Menunggu Tinjauan dan sama dengan versi yang dilihat.
 * 3. Minta revisi hanya bila revisi terpakai < revision_limit.
 * 4. Setujui -> status approved + review_note opsional + reviewed_at.
 *    Minta revisi -> status revision_requested + 1 baris revision_requests + reviewed_at.
 * [PBI-35] Kesepakatan menjadi Selesai bila seluruh termin sudah dikonfirmasi.
 */
class SubmissionReviewService
{
    public function __construct(
        private SubmissionService $submissions,
        private PaymentConfirmationService $payments,
        private SubmissionPresenter $presenter,
    ) {}

    /**
     * Menyimpan keputusan peninjauan UMKM.
     *
     * @throws SubmissionReviewNotAllowedException
     */
    public function decide(
        Agreement $agreement,
        int $submissionId,
        string $decision,
        ?string $note
    ): Submission {
        return DB::transaction(function () use (
            $agreement,
            $submissionId,
            $decision,
            $note
        ) {
            $locked = Agreement::query()
                ->whereKey($agreement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $latest = Submission::query()
                ->where('agreement_id', $locked->id)
                ->orderByDesc('version_number')
                ->lockForUpdate()
                ->first();

            if ($reason = $this->blockReason($locked, $latest)) {
                throw new SubmissionReviewNotAllowedException($reason);
            }

            if ((int) $latest->id !== $submissionId) {
                throw new SubmissionReviewNotAllowedException(
                    SubmissionReviewMessages::MSG_STALE
                );
            }

            if ($decision === 'revision') {
                if (! $locked->canRequestRevision()) {
                    throw new SubmissionReviewNotAllowedException(
                        $this->limitMessage($locked)
                    );
                }

                RevisionRequest::create([
                    'submission_id' => $latest->id,
                    'note' => (string) $note,
                ]);

                $latest->update([
                    'status' => SubmissionStatus::RevisionRequested,
                    'review_note' => null,
                    'reviewed_at' => now(),
                ]);
            } else {
                $latest->update([
                    'status' => SubmissionStatus::Approved,
                    'review_note' => $note,
                    'reviewed_at' => now(),
                ]);

                // [PBI-35] Semua termin bisa saja sudah dikonfirmasi
                // sebelum hasil pekerjaan disetujui.
                $this->payments->completeIfFulfilled($locked);
            }

            return $latest;
        });
    }

    /**
     * Menghasilkan pesan keberhasilan berdasarkan keputusan peninjauan.
     */
    public function successMessage(Submission $submission): string
    {
        $template = $submission->status === SubmissionStatus::Approved
            ? SubmissionReviewMessages::MSG_APPROVED
            : SubmissionReviewMessages::MSG_REVISION;

        return str_replace(
            ':version',
            (string) $submission->version_number,
            $template
        );
    }

    /**
     * Alasan keputusan tidak dapat diberikan,
     * atau null bila versi terakhir menunggu tinjauan.
     */
    public function blockReason(
        Agreement $agreement,
        ?Submission $latest
    ): ?string {
        if (! $agreement->isActive()) {
            return str_replace(
                ':status',
                $agreement->status->label(),
                SubmissionReviewMessages::MSG_AGREEMENT_INACTIVE
            );
        }

        if ($latest === null) {
            return SubmissionReviewMessages::MSG_NO_SUBMISSION;
        }

        return $latest->reviewBlockReason();
    }

    /**
     * Menghasilkan pesan ketika batas revisi sudah habis.
     */
    public function limitMessage(Agreement $agreement): string
    {
        return str_replace(
            [':used', ':limit'],
            [
                (string) $this->submissions->revisionsUsed($agreement),
                (string) $agreement->revision_limit,
            ],
            SubmissionReviewMessages::MSG_LIMIT_REACHED
        );
    }

    /**
     * Data halaman Tinjau Hasil Pekerjaan (UMKM).
     */
    public function page(Agreement $agreement): array
    {
        $agreement->loadMissing([
            'application.project.umkmProfile',
            'application.candidateProfile',
        ]);

        $history = $this->submissions->history($agreement);
        $latest = $history->first();
        $used = $this->submissions->revisionsUsed($agreement);
        $limit = (int) $agreement->revision_limit;
        $blocker = $this->blockReason($agreement, $latest);
        $fileRoute = 'umkm.kesepakatan.penyerahan.berkas';

        $parties = AgreementHeader::parties($agreement);

        return [
            'agreement' => $agreement,
            'project' => $parties['project'],
            'code' => 'Kesepakatan #'.$agreement->id,
            'candidateName' => $parties['candidateName'],
            'stages' => $this->presenter->stages($agreement, $latest),

            'latest' => $latest
                ? $this->presenter->present($agreement, $latest, $fileRoute)
                : null,

            'latestModel' => $latest,

            'history' => $history
                ->map(
                    fn (Submission $s) => $this->presenter->present(
                        $agreement,
                        $s,
                        $fileRoute
                    )
                )
                ->all(),

            'revision' => [
                'used' => $used,
                'limit' => $limit,
                'remaining' => max(0, $limit - $used),
                'percent' => $limit > 0
                    ? (int) min(100, round($used / $limit * 100))
                    : 100,
                'canRequest' => $used < $limit,
            ],

            'decision' => [
                'canDecide' => $blocker === null,
                'message' => $blocker,
            ],
        ];
    }
}
