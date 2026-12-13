<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\CandidateProfile;
use App\Models\Evaluation;
use App\Support\AgreementPresenter;
use App\Support\SelectionPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * [PBI-39 / PBI-40 / FR-xx] Riwayat Pengalaman Kerja (Kandidat): proyek yang kesepakatannya sudah Selesai,
 * beserta evaluasi yang diterima dari UMKM, dan evaluasi yang sudah diberikan kandidat ke UMKM.
 *
 * Halaman ini hanya membaca data. Evaluasi sendiri dibuat di PBI-37 (UMKM menilai kandidat) dan
 * PBI-38 (kandidat menilai UMKM); proyek yang kandidat belum menilai UMKM-nya tidak tampil di tab
 * "Evaluasi yang Saya Berikan" (bukan form kosong, karena mengisi form itu bukan tugas halaman ini).
 *
 * Tidak ada kolom completed_at pada agreements, sehingga deadline kesepakatan dipakai sebagai acuan
 * "proyek selesai pada" dan approved_at (disetujui kandidat, awal pengerjaan) sebagai acuan urutan
 * terbaru dulu (BR-39-06).
 */
class CandidateHistoryService
{
    /** Urutan + label tab halaman Riwayat & Evaluasi. */
    public const TABS = [
        'proyek' => 'Riwayat Proyek',
        'evaluasi' => 'Evaluasi yang Saya Berikan',
    ];

    /** [BR-39-12] Riwayat dipaginasi, 10 proyek per halaman. */
    public const PER_PAGE = 10;

    public function __construct(
        private readonly RatingSummaryService $ratingSummary = new RatingSummaryService(),
    ) {}

    /** Kesepakatan Selesai milik kandidat, terbaru (tanggal mulai/approved_at) dulu. */
    private function completedAgreementsQuery(?CandidateProfile $profile): Builder
    {
        return Agreement::query()
            ->whereHas('application', fn ($q) => $q->where('candidate_profile_id', $profile?->id ?? 0))
            ->where('status', AgreementStatus::Completed)
            ->with(['application.project.category', 'application.project.umkmProfile', 'evaluations'])
            ->orderByDesc('approved_at');
    }

    /** Subset di atas yang sudah dinilai kandidat ke UMKM-nya (tab "Evaluasi yang Saya Berikan"). */
    private function givenQuery(?CandidateProfile $profile): Builder
    {
        return $this->completedAgreementsQuery($profile)
            ->whereHas('evaluations', fn ($q) => $q->where('reviewer_id', $profile?->user_id ?? 0));
    }

    /** Statistik kartu ringkasan: rata-rata penilaian, jumlah proyek selesai, pengalaman terbaru. */
    public function stats(?CandidateProfile $profile): array
    {
        $user = $profile?->user;
        $latest = $this->completedAgreementsQuery($profile)->first();
        $summary = $user ? $this->ratingSummary->forReviewee($user->id) : [
            'average_raw' => null,
            'average_formatted' => null,
            'count' => 0,
        ];

        return [
            'averageRating' => $summary['average_raw'],
            'averageFormatted' => $summary['average_formatted'],
            'evaluationCount' => $summary['count'],
            'completedCount' => $this->completedAgreementsQuery($profile)->count(),
            'latestTitle' => $latest?->application?->project?->title,
            'latestMonth' => $latest?->deadline ? $latest->deadline->copy()->locale('id')->translatedFormat('M Y') : null,
        ];
    }

    /** Jumlah per tab, untuk badge tab. */
    public function counts(?CandidateProfile $profile): array
    {
        return [
            'proyek' => $this->completedAgreementsQuery($profile)->count(),
            'evaluasi' => $this->givenQuery($profile)->count(),
        ];
    }

    /** Tab "Riwayat Proyek": tiap proyek selesai + evaluasi yang diterima dari UMKM (bila ada). */
    public function projects(?CandidateProfile $profile): LengthAwarePaginator
    {
        return $this->completedAgreementsQuery($profile)
            ->paginate(self::PER_PAGE)
            ->through(fn (Agreement $a) => $this->row($a, $this->received($a, $profile), 'dari UMKM'));
    }

    /** Tab "Evaluasi yang Saya Berikan": hanya proyek yang sudah dinilai kandidat ke UMKM-nya. */
    public function givenEvaluations(?CandidateProfile $profile): LengthAwarePaginator
    {
        return $this->givenQuery($profile)
            ->paginate(self::PER_PAGE)
            ->through(fn (Agreement $a) => $this->row($a, $this->given($a, $profile), 'oleh Anda'));
    }

    private function received(Agreement $agreement, ?CandidateProfile $profile): ?Evaluation
    {
        return $agreement->evaluations->firstWhere('reviewee_id', $profile?->user_id ?? 0);
    }

    private function given(Agreement $agreement, ?CandidateProfile $profile): ?Evaluation
    {
        return $agreement->evaluations->firstWhere('reviewer_id', $profile?->user_id ?? 0);
    }

    /**
     * Satu baris kartu riwayat (teks ditampilkan lewat {{ }} oleh Blade sehingga di-escape, BR-39-10).
     *
     * @return array{code:string,title:string,category:string,umkmName:string,period:string,labelPenilai:string,evaluation:?array{rating:int,comment:?string}}
     */
    private function row(Agreement $agreement, ?Evaluation $evaluation, string $labelPenilai): array
    {
        $project = $agreement->application?->project;

        return [
            'code' => AgreementPresenter::code($agreement),
            'title' => $project?->title ?? '-',
            'category' => $project?->category?->name ?? '-',
            'umkmName' => $project?->umkmProfile?->business_name ?? '-',
            'period' => $this->period($agreement),
            'labelPenilai' => $labelPenilai,
            'evaluation' => $evaluation === null ? null : [
                'rating' => $evaluation->rating,
                'comment' => $evaluation->comment,
            ],
        ];
    }

    /** "10 Nov – 1 Des 2026": mulai dari kesepakatan disetujui kandidat sampai tenggat kesepakatan. */
    private function period(Agreement $agreement): string
    {
        $start = $agreement->approved_at;
        $end = $agreement->deadline;

        if ($end === null) {
            return '-';
        }

        if ($start === null) {
            return SelectionPresenter::date($end);
        }

        $startFormat = $start->isSameYear($end) ? 'j M' : 'j M Y';

        return $start->copy()->locale('id')->translatedFormat($startFormat).' – '.SelectionPresenter::date($end);
    }
}