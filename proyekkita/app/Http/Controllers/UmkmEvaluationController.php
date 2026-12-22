<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Evaluation;
use App\Services\EvaluationService;
use App\Support\AgreementHeader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UmkmEvaluationController extends Controller
{
    public function __construct(private EvaluationService $evaluations) {}

    public function index(): View
    {
        $user = Auth::user()?->loadMissing('candidateProfile');

        $evaluations = Evaluation::query()
            ->with(['agreement.application.project.umkmProfile', 'reviewee'])
            ->where('reviewer_id', $user->id)
            ->latest('created_at')
            ->get();

        $evaluatedAgreementIds = $evaluations->pluck('agreement_id')->filter()->all();

        $completedAgreements = $this->completedAgreementsQuery($user->id)
            ->when(
                count($evaluatedAgreementIds) > 0,
                fn ($query) => $query->whereNotIn('id', $evaluatedAgreementIds)
            )
            ->latest('id')
            ->get()
            ->map(fn (Agreement $agreement) => $this->buildAgreementViewData($agreement));

        return view('kandidat.evaluation.index', [
            'user' => $user,
            'evaluations' => $evaluations,
            'completedAgreements' => $completedAgreements,
        ]);
    }

    public function create(int $agreement): View|RedirectResponse
    {
        $user = Auth::user()?->loadMissing('candidateProfile');

        $agreementModel = $this->findAuthorizedCompletedAgreement($user->id, $agreement);

        if (! $agreementModel) {
            return redirect()
                ->route('kandidat.evaluasi.index')
                ->with('error', 'Kesepakatan tidak ditemukan atau belum berstatus selesai.');
        }

        $existingEvaluation = $this->evaluations->given($agreementModel->id, $user->id);
        $agreementViewData = $this->buildAgreementViewData($agreementModel);
        $umkmStats = $this->resolveUmkmStats($agreementModel);

        return view('kandidat.evaluation.create', [
            'user' => $user,
            'agreement' => $agreementViewData,
            'existingEvaluation' => $existingEvaluation,
            'isReadOnly' => $existingEvaluation !== null,
            'averageRating' => $umkmStats['average'],
            'totalEvaluations' => $umkmStats['count'],
        ]);
    }

    public function store(Request $request, int $agreement): RedirectResponse
    {
        $user = Auth::user();

        $agreementModel = $this->findAuthorizedCompletedAgreement($user->id, $agreement);

        if (! $agreementModel) {
            return redirect()
                ->route('kandidat.evaluasi.index')
                ->with('error', 'Kesepakatan tidak valid untuk dievaluasi.');
        }

        if ($this->evaluations->given($agreementModel->id, $user->id)) {
            return redirect()
                ->route('kandidat.kesepakatan.evaluasi.create', $agreementModel->id)
                ->with('error', 'Evaluasi untuk kesepakatan ini sudah dikirim dan tidak dapat diubah atau dihapus.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $umkmUserId = $this->resolveUmkmUserId($agreementModel);

        if (! $umkmUserId) {
            return back()
                ->withInput()
                ->withErrors(['reviewee' => 'Data akun UMKM tujuan evaluasi tidak ditemukan.']);
        }

        DB::transaction(function () use ($validated, $agreementModel, $user, $umkmUserId): void {
            Evaluation::create([
                'agreement_id' => $agreementModel->id,
                'reviewer_id' => $user->id,
                'reviewee_id' => $umkmUserId,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        });

        return redirect()
            ->route('kandidat.kesepakatan.evaluasi.create', $agreementModel->id)
            ->with('success', 'Evaluasi UMKM berhasil dikirim.');
    }

    protected function completedAgreementsQuery(int $userId)
    {
        return Agreement::query()
            ->with(['application.candidateProfile', 'application.project.umkmProfile'])
            ->where('status', AgreementStatus::Completed->value)
            ->whereHas('application.candidateProfile', function ($query) use ($userId): void {
                $query->where('user_id', $userId);
            });
    }

    protected function findAuthorizedCompletedAgreement(int $userId, int $agreementId): ?Agreement
    {
        return $this->completedAgreementsQuery($userId)
            ->whereKey($agreementId)
            ->first();
    }

    protected function resolveUmkmUserId(Agreement $agreement): ?int
    {
        $partyUserId = AgreementHeader::party($agreement, true)['user_id'] ?? null;
        if ($partyUserId) {
            return (int) $partyUserId;
        }

        $profileUserId = $agreement->application?->project?->umkmProfile?->user_id;

        return $profileUserId ? (int) $profileUserId : null;
    }

    /** @return array{average: float, count: int} */
    protected function resolveUmkmStats(Agreement $agreement): array
    {
        $umkmUserId = $this->resolveUmkmUserId($agreement);

        if ($umkmUserId) {
            $serviceStats = $this->evaluations->stats($umkmUserId);
            $count = (int) ($serviceStats['count'] ?? 0);

            if ($count > 0) {
                return [
                    'average' => (float) ($serviceStats['average'] ?? 0),
                    'count' => $count,
                ];
            }
        }

        $targetIds = collect([
            $umkmUserId,
            $agreement->application?->project?->umkmProfile?->id,
            $agreement->application?->project?->umkm_profile_id,
        ])->filter()->unique()->values()->all();

        if (empty($targetIds)) {
            return ['average' => 0.0, 'count' => 0];
        }

        $agg = Evaluation::query()
            ->whereIn('reviewee_id', $targetIds)
            ->selectRaw('COALESCE(AVG(rating), 0) as avg_rating, COUNT(*) as total_evaluations')
            ->first();

        return [
            'average' => (float) ($agg?->avg_rating ?? 0),
            'count' => (int) ($agg?->total_evaluations ?? 0),
        ];
    }

    protected function buildAgreementViewData(Agreement $agreement): object
    {
        $project = $agreement->application?->project;

        return (object) [
            'id' => $agreement->id,
            'umkm_name' => $project?->umkmProfile?->business_name ?? 'UMKM Mitra',
            'project_title' => $project?->title ?? 'Proyek Kesepakatan',
            'code' => 'KSP-'.$agreement->id,
        ];
    }
}