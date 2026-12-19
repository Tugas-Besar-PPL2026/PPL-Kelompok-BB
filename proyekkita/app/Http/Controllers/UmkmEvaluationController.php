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
        $user = Auth::user();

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
        $user = Auth::user();
        $agreementModel = $this->findAuthorizedCompletedAgreement($user->id, $agreement);

        if (! $agreementModel) {
            return $this->redirectWithError(
                'kandidat.evaluasi.index',
                'Kesepakatan tidak ditemukan atau belum berstatus selesai.'
            );
        }

        $existingEvaluation = $this->evaluations->given($agreementModel->id, $user->id);
        $umkmStats = $this->evaluations->stats($this->resolveUmkmUserId($agreementModel));

        return view('kandidat.evaluation.create', [
            'user' => $user,
            'agreement' => $this->buildAgreementViewData($agreementModel),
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
            return $this->redirectWithError(
                'kandidat.evaluasi.index',
                'Kesepakatan tidak valid untuk dievaluasi.'
            );
        }

        if ($this->evaluations->given($agreementModel->id, $user->id)) {
            return $this->redirectWithError(
                'kandidat.kesepakatan.evaluasi.create',
                'Evaluasi untuk kesepakatan ini sudah dikirim dan tidak dapat diubah atau dihapus.',
                $agreementModel->id
            );
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->storeEvaluation($agreementModel, $user->id, $validated);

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

    private function resolveUmkmUserId(Agreement $agreement): int
    {
        return (int) AgreementHeader::party($agreement, true)['user_id'];
    }

    /**
     * @param  array{rating: int|string, comment?: string|null}  $validated
     */
    private function storeEvaluation(Agreement $agreement, int $reviewerId, array $validated): void
    {
        $umkmUserId = $this->resolveUmkmUserId($agreement);

        DB::transaction(function () use ($validated, $agreement, $reviewerId, $umkmUserId): void {
            Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id' => $reviewerId,
                'reviewee_id' => $umkmUserId,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        });
    }

    private function redirectWithError(string $route, string $message, ?int $agreementId = null): RedirectResponse
    {
        $redirect = $agreementId !== null
            ? redirect()->route($route, $agreementId)
            : redirect()->route($route);

        return $redirect->with('error', $message);
    }
}