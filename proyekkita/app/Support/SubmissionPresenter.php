<?php

namespace App\Support;

use App\Enums\AgreementStatus;
use App\Enums\SubmissionStatus;
use App\Models\Agreement;
use App\Models\Submission;
use App\Services\SubmissionFileService;
use App\Services\SubmissionService;

/**
 * [PBI-31 / PBI-32 / PBI-33] Data tampilan halaman Penyerahan Hasil (kandidat) dan Tinjau Hasil (UMKM):
 * linimasa tahapan, keadaan form, banner revisi, dan baris Riwayat Versi. Hanya membaca data.
 */
class SubmissionPresenter
{
    public function __construct(
        private SubmissionService $submissions,
        private SubmissionFileService $files,
    ) {}

    /** Data lengkap halaman Penyerahan Hasil untuk kandidat pemilik kesepakatan. */
    public function page(Agreement $agreement): array
    {
        $agreement->loadMissing(['application.project.umkmProfile', 'application.candidateProfile']);

        $history = $this->submissions->history($agreement);
        $latest = $history->first();
        $deadline = $agreement->deadline;

        return AgreementHeader::parties($agreement) + [
            'agreement' => $agreement,
            'code' => 'Kesepakatan #'.$agreement->id,
            'deadline' => $deadline ? SelectionPresenter::date($deadline) : null,
            'deadlinePassed' => $deadline !== null && $deadline->copy()->startOfDay()->lt(today()),
            'stages' => $this->stages($agreement, $latest),
            'form' => $this->formState($agreement, $latest),
            'revision' => $this->activeRevision($agreement, $latest),
            'history' => $history->map(fn (Submission $submission) => $this->present($agreement, $submission))->all(),
        ];
    }

    /**
     * Keadaan form penyerahan. blocker: null (boleh mengirim), 'agreement', 'submitted', 'approved'.
     * mode: 'first' (Versi 1, PBI-31) atau 'revision' (versi perbaikan setelah revisi diminta, PBI-33).
     *
     * @return array{canSubmit: bool, blocker: ?string, message: ?string, nextVersion: int, latest: ?Submission, mode: string}
     */
    public function formState(Agreement $agreement, ?Submission $latest): array
    {
        $nextVersion = ($latest?->version_number ?? 0) + 1;
        $mode = $latest?->status === SubmissionStatus::RevisionRequested ? 'revision' : 'first';

        if ($reason = $this->submissions->agreementBlockReason($agreement)) {
            return ['canSubmit' => false, 'blocker' => 'agreement', 'message' => $reason, 'nextVersion' => $nextVersion, 'latest' => $latest, 'mode' => $mode];
        }

        [$blocker, $message] = match ($latest?->status) {
            null, SubmissionStatus::RevisionRequested => [null, null],
            SubmissionStatus::Submitted => ['submitted', "Versi {$latest->version_number} sedang ditinjau UMKM."],
            SubmissionStatus::Approved => ['approved', 'Hasil pekerjaan sudah disetujui UMKM.'],
        };

        return ['canSubmit' => $blocker === null, 'blocker' => $blocker, 'message' => $message, 'nextVersion' => $nextVersion, 'latest' => $latest, 'mode' => $mode];
    }

    /**
     * [PBI-33] Permintaan revisi yang sedang berlaku (versi terakhir Perlu Revisi), untuk banner di halaman kandidat.
     *
     * @return array{version: int, note: string, requestedAt: ?string, used: int, limit: int}|null
     */
    public function activeRevision(Agreement $agreement, ?Submission $latest): ?array
    {
        if ($latest === null || $latest->status !== SubmissionStatus::RevisionRequested) {
            return null;
        }

        $request = $latest->revisionRequests->first();

        return [
            'version' => $latest->version_number,
            'note' => (string) $request?->note,
            'requestedAt' => $request?->created_at ? AgreementHeader::wib($request->created_at) : null,
            'used' => $this->submissions->revisionsUsed($agreement),
            'limit' => (int) $agreement->revision_limit,
        ];
    }

    /**
     * Satu baris Riwayat Versi, siap ditampilkan (teks di-escape oleh Blade).
     * $fileRoute: route unduh berkas sesuai peran (kandidat: PBI-31, UMKM: PBI-32).
     */
    public function present(Agreement $agreement, Submission $submission, string $fileRoute = 'kandidat.kesepakatan.penyerahan.berkas'): array
    {
        $file = $this->files->locateFile($submission);

        return [
            'model' => $submission,
            'version' => $submission->version_number,
            'statusLabel' => $submission->status->label(),
            'statusBadge' => $submission->status->badge(),
            'hasFile' => $submission->fileName() !== null,
            'fileName' => $submission->fileName(),
            'fileSize' => $file ? SelectionPresenter::fileSize($file['size']) : null,
            'fileUrl' => $file ? route($fileRoute, [$agreement, $submission]) : null,
            'link' => SelectionPresenter::safeUrl($submission->result_link),
            'description' => $submission->description,
            'note' => $submission->note(),
        ] + $this->times($submission);
    }

    /** Waktu penyerahan dan waktu peninjauan sebuah versi dalam WIB. */
    private function times(Submission $submission): array
    {
        $submittedAt = $submission->submitted_at;

        return [
            'submittedAt' => $submittedAt ? AgreementHeader::wib($submittedAt) : null,
            'submittedDate' => $submittedAt ? AgreementHeader::wibDate($submittedAt) : null,
            'reviewedAt' => $submission->reviewed_at ? AgreementHeader::wib($submission->reviewed_at) : null,
        ];
    }

    /**
     * Linimasa 5 tahap (Figma). Hanya memakai data yang tersedia; tahap milik PBI lain tampil abu-abu.
     *
     * @return list<array{label: string, note: string, state: string}> state: done | current | todo
     */
    public function stages(Agreement $agreement, ?Submission $latest): array
    {
        $completed = $agreement->status === AgreementStatus::Completed;
        $running = in_array($agreement->status, [AgreementStatus::Active, AgreementStatus::Completed], true);
        $progress = $agreement->progressUpdates()->first();
        $review = $this->reviewStage($latest);
        $paymentStage = $agreement->isActive() && $latest?->status === SubmissionStatus::Approved;
        if (! $running) {
            $review[1] = 'todo';
        }

        return [
            [
                'label' => 'Kesepakatan aktif',
                'note' => $agreement->approved_at ? 'Disetujui '.SelectionPresenter::date($agreement->approved_at) : $agreement->status->label(),
                'state' => $running ? 'done' : 'todo',
            ],
            [
                'label' => 'Pengerjaan',
                'note' => $progress ? 'Progres '.$progress->percentage.'%' : 'Belum ada laporan progres',
                'state' => $latest !== null || $completed ? 'done' : ($running ? 'current' : 'todo'),
            ],
            ['label' => 'Peninjauan hasil', 'note' => $review[0], 'state' => $review[1]],
            [
                'label' => 'Pembayaran',
                'note' => $completed ? 'Selesai' : ($paymentStage ? 'Periksa status termin' : 'Menunggu tahapan sebelumnya'),
                'state' => $completed ? 'done' : ($paymentStage ? 'current' : 'todo'),
            ],
            ['label' => 'Selesai', 'note' => $completed ? 'Kesepakatan selesai' : 'Menunggu tahapan sebelumnya', 'state' => $completed ? 'done' : 'todo'],
        ];
    }

    /** Tahap "Peninjauan hasil": [catatan, state] sesuai status versi terakhir. */
    private function reviewStage(?Submission $latest): array
    {
        return match ($latest?->status) {
            null => ['Belum ada penyerahan', 'todo'],
            SubmissionStatus::Submitted => ["Versi {$latest->version_number} menunggu tinjauan", 'current'],
            SubmissionStatus::RevisionRequested => ["Versi {$latest->version_number} perlu revisi", 'current'],
            SubmissionStatus::Approved => ["Versi {$latest->version_number} disetujui", 'done'],
        };
    }
}
