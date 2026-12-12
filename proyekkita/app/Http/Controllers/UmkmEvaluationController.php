<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Evaluation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UmkmEvaluationController extends Controller
{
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
            return redirect()
                ->route('kandidat.evaluasi.index')
                ->with('error', 'Kesepakatan tidak ditemukan atau belum berstatus selesai.');
        }

        $existingEvaluation = Evaluation::query()
            ->where('agreement_id', $agreementModel->id)
            ->where('reviewer_id', $user->id)
            ->first();

        $umkmUserId = $this->resolveUmkmUserId($agreementModel);
        $umkmStats = $this->getUmkmEvaluationStats($umkmUserId);
        $agreementViewData = $this->buildAgreementViewData($agreementModel);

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

        $alreadyEvaluated = Evaluation::query()
            ->where('agreement_id', $agreementModel->id)
            ->where('reviewer_id', $user->id)
            ->exists();

        if ($alreadyEvaluated) {
            return redirect()
                ->route('kandidat.kesepakatan.evaluasi.create', $agreementModel->id)
                ->with('error', 'Evaluasi untuk kesepakatan ini sudah dikirim dan tidak dapat diubah atau dihapus.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $umkmUserId = $this->resolveUmkmUserId($agreementModel);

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
        $completedValue = defined(AgreementStatus::class.'::Completed')
            ? AgreementStatus::Completed->value
            : 'completed';

        return Agreement::query()
            ->with(['application.candidateProfile', 'application.project.umkmProfile'])
            ->whereIn('status', [$completedValue, 'completed', 'selesai'])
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
        $project = optional(optional($agreement->application)->project);

        return $project->umkm_user_id
            ?? $project->user_id
            ?? optional($project->umkmProfile)->user_id
            ?? null;
    }

    protected function getUmkmEvaluationStats(?int $umkmUserId): array
    {
        if (! $umkmUserId) {
            return ['average' => 0, 'count' => 0];
        }

        $query = Evaluation::query()
            ->where('reviewee_id', $umkmUserId);

        $count = (clone $query)->count();
        $average = $count > 0 ? round((float) (clone $query)->avg('rating'), 1) : 0;

        return [
            'average' => $average,
            'count' => $count,
        ];
    }

    protected function buildAgreementViewData(Agreement $agreement): object
    {
        $project = optional(optional($agreement->application)->project);
        $umkmName = $project->umkm_name
            ?? optional($project->umkmProfile)->business_name
            ?? optional($project->umkmProfile)->name
            ?? 'UMKM Mitra';

        return (object) [
            'id' => $agreement->id,
            'umkm_name' => $umkmName,
            'project_title' => $project->title ?? $project->name ?? 'Proyek Kesepakatan',
            'code' => $agreement->code ?? ('KSP-'.$agreement->id),
        ];
    }
}