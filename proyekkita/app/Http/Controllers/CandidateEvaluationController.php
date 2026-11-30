<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\Evaluation;
use App\Notifications\CandidateEvaluatedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CandidateEvaluationController extends Controller
{
    private function resolveUmkmUserId(Agreement $agreement): ?int
    {
        $agreement->loadMissing('application.project');
        $project = $agreement->application?->project;

        if (! $project) {
            return null;
        }

        return $project->umkm_user_id
            ?? $project->umkm_id
            ?? $project->user_id
            ?? null;
    }

    private function resolveCandidateUserId(Agreement $agreement): ?int
    {
        $agreement->loadMissing('application');
        $application = $agreement->application;

        if (! $application) {
            return null;
        }

        return $application->candidate_user_id
            ?? $application->candidate_id
            ?? $application->user_id
            ?? null;
    }

    public function create(Agreement $agreement)
    {
        $user = Auth::user();
        $umkmUserId = $this->resolveUmkmUserId($agreement);

        if ($umkmUserId !== null && $umkmUserId !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kesepakatan ini.');
        }

        $existingEvaluation = Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $user->id)
            ->first();

        $isCompleted = $agreement->status === AgreementStatus::Completed
            || $agreement->status === AgreementStatus::Completed->value;

        return view('umkm.evaluations.create', [
            'agreement' => $agreement,
            'candidate' => $agreement->application?->candidate ?? $agreement->application?->user,
            'existingEvaluation' => $existingEvaluation,
            'isCompleted' => $isCompleted,
        ]);
    }

    public function store(Request $request, Agreement $agreement)
    {
        $user = Auth::user();
        $umkmUserId = $this->resolveUmkmUserId($agreement);

        if ($umkmUserId !== null && $umkmUserId !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengevaluasi kesepakatan ini.');
        }

        $isCompleted = $agreement->status === AgreementStatus::Completed
            || $agreement->status === AgreementStatus::Completed->value;

        if (! $isCompleted) {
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
            'comment' => ['required', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal adalah 1 bintang.',
            'rating.max' => 'Rating maksimal adalah 5 bintang.',
            'comment.required' => 'Komentar evaluasi wajib diisi.',
            'comment.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $candidateUserId = $this->resolveCandidateUserId($agreement);

        DB::transaction(function () use ($agreement, $user, $candidateUserId, $validated) {
            $evaluation = Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id' => $user->id,
                'reviewee_id' => $candidateUserId,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]);

            $candidate = $agreement->application?->candidate ?? $agreement->application?->user;
            if ($candidate) {
                $candidate->notify(new CandidateEvaluatedNotification($evaluation));
            }
        });

        return redirect()
            ->route('umkm.kesepakatan.evaluasi.create', $agreement)
            ->with('success', 'Evaluasi kandidat berhasil dikirim.');
    }
}