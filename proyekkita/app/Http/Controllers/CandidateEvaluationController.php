<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\CandidateProfile;
use App\Models\Evaluation;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CandidateEvaluationController extends Controller
{
    /** User UMKM pemilik proyek: agreement -> application -> project -> umkmProfile -> user_id. */
    private function resolveUmkmUserId(Agreement $agreement): ?int
    {
        $agreement->loadMissing('application.project.umkmProfile');

        $userId = $agreement->application?->project?->umkmProfile?->user_id;

        return $userId !== null ? (int) $userId : null;
    }

    /** User kandidat: agreement -> application -> candidate_profile_id -> candidate_profiles.user_id. */
    private function resolveCandidateUserId(Agreement $agreement): ?int
    {
        $agreement->loadMissing('application');

        $profileId = $agreement->application?->candidate_profile_id;

        if (! $profileId) {
            return null;
        }

        $userId = CandidateProfile::whereKey($profileId)->value('user_id');

        return $userId !== null ? (int) $userId : null;
    }

    private function isCompleted(Agreement $agreement): bool
    {
        return $agreement->status === AgreementStatus::Completed
            || $agreement->status === AgreementStatus::Completed->value;
    }

    public function index()
    {
        $user = Auth::user();
        $umkmProfile = UmkmProfile::where('user_id', $user->id)->first();

        $agreements = Agreement::with(['application.project', 'application.candidateProfile'])
            ->whereHas('application.project.umkmProfile', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest('id')
            ->get()
            ->map(function (Agreement $item) use ($user) {
                $evaluation = Evaluation::where('agreement_id', $item->id)
                    ->where('reviewer_id', $user->id)
                    ->first();

                $candidateName = $item->application?->candidateProfile?->full_name
                    ?? User::whereKey($item->application?->candidate_user_id)->value('name')
                    ?? 'Kandidat';

                $completed = $this->isCompleted($item);

                return [
                    'agreement' => $item,
                    'candidate_name' => $candidateName,
                    'project_title' => $item->application?->project?->title ?? 'Proyek UMKM',
                    'is_completed' => $completed,
                    'evaluation' => $evaluation,
                ];
            });

        return view('umkm.evaluations.index', [
            'umkmProfile' => $umkmProfile,
            'items' => $agreements,
        ]);
    }

    public function create(Agreement $agreement)
    {
        $user = Auth::user();

        if ($this->resolveUmkmUserId($agreement) !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kesepakatan ini.');
        }

        $agreement->loadMissing(['application.project', 'application.candidateProfile']);

        $existingEvaluation = Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $user->id)
            ->first();

        $candidateUserId = $this->resolveCandidateUserId($agreement);
        $candidate = $candidateUserId ? User::find($candidateUserId) : null;
        $umkmProfile = UmkmProfile::where('user_id', $user->id)->first();

        $otherAgreements = Agreement::with(['application.project', 'application.candidateProfile'])
            ->where('id', '!=', $agreement->id)
            ->whereHas('application.project.umkmProfile', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest('id')
            ->take(5)
            ->get()
            ->map(function (Agreement $item) use ($user) {
                $itemEval = Evaluation::where('agreement_id', $item->id)
                    ->where('reviewer_id', $user->id)
                    ->first();

                $itemCandidateName = $item->application?->candidateProfile?->full_name
                    ?? User::whereKey($item->application?->candidate_user_id)->value('name')
                    ?? 'Kandidat';

                $itemCompleted = $this->isCompleted($item);

                return [
                    'agreement' => $item,
                    'candidate_name' => $itemCandidateName,
                    'project_title' => $item->application?->project?->title ?? 'Proyek UMKM',
                    'is_completed' => $itemCompleted,
                    'rating' => $itemEval?->rating,
                ];
            });

        return view('umkm.evaluations.create', [
            'agreement' => $agreement,
            'candidate' => $candidate,
            'candidateName' => $agreement->application?->candidateProfile?->full_name ?? ($candidate?->name ?? '-'),
            'project' => $agreement->application?->project,
            'umkmProfile' => $umkmProfile,
            'existingEvaluation' => $existingEvaluation,
            'isCompleted' => $this->isCompleted($agreement),
            'otherEvaluations' => $otherAgreements,
        ]);
    }

    public function store(Request $request, Agreement $agreement)
    {
        $user = Auth::user();

        if ($this->resolveUmkmUserId($agreement) !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengevaluasi kesepakatan ini.');
        }

        if (! $this->isCompleted($agreement)) {
            return back()
                ->withInput()
                ->withErrors(['status' => 'Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus Selesai.']);
        }

        $alreadyEvaluated = Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $user->id)
            ->exists();

        if ($alreadyEvaluated) {
            return redirect()
                ->route('umkm.kesepakatan.evaluasi.create', $agreement)
                ->withErrors(['duplicate' => 'Evaluasi untuk kesepakatan ini sudah dikirim dan tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal adalah 1 bintang.',
            'rating.max' => 'Rating maksimal adalah 5 bintang.',
            'comment.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $candidateUserId = $this->resolveCandidateUserId($agreement);
        $commentValue = array_key_exists('comment', $validated) && $validated['comment'] !== null
            ? $validated['comment']
            : '';

        DB::transaction(function () use ($agreement, $user, $candidateUserId, $validated, $commentValue) {
            Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id' => $user->id,
                'reviewee_id' => $candidateUserId,
                'rating' => $validated['rating'],
                'comment' => $commentValue,
            ]);
        });

        try {
            $candidate = $candidateUserId ? User::find($candidateUserId) : null;
            if ($candidate) {
                $candidate->notifications()->create([
                    'title' => 'Evaluasi baru',
                    'message' => 'UMKM telah memberikan evaluasi untuk pekerjaan Anda.',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal membuat notifikasi evaluasi: '.$e->getMessage());
        }

        return redirect()
            ->route('umkm.kesepakatan.evaluasi.create', $agreement)
            ->with('success', 'Evaluasi kandidat berhasil dikirim.');
    }
}