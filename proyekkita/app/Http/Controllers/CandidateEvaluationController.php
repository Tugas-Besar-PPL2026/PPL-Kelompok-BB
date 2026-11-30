<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Evaluation;
use App\Notifications\CandidateEvaluatedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CandidateEvaluationController extends Controller
{
    public function create(Agreement $agreement)
    {
        $user = Auth::user();

        if ($agreement->umkm_user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kesepakatan ini.');
        }

        $existingEvaluation = Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $user->id)
            ->first();

        return view('umkm.evaluations.create', [
            'agreement' => $agreement,
            'candidate' => $agreement->candidate,
            'existingEvaluation' => $existingEvaluation,
            'isCompleted' => strtolower($agreement->status) === 'selesai',
        ]);
    }

    public function store(Request $request, Agreement $agreement)
    {
        $user = Auth::user();

        if ($agreement->umkm_user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengevaluasi kesepakatan ini.');
        }

        if (strtolower($agreement->status) !== 'selesai') {
            return back()
                ->withInput()
                ->withErrors(['status' => 'Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus Selesai.']);
        }

        $alreadyEvaluated = Evaluation::where('agreement_id', $agreement->id)
            ->where('reviewer_id', $user->id)
            ->exists();

        if ($alreadyEvaluated) {
            return redirect()
                ->route('umkm.evaluations.create', $agreement)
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

        DB::transaction(function () use ($agreement, $user, $validated) {
            $evaluation = Evaluation::create([
                'agreement_id' => $agreement->id,
                'reviewer_id' => $user->id,
                'reviewee_id' => $agreement->candidate_user_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]);

            if ($agreement->candidate) {
                $agreement->candidate->notify(new CandidateEvaluatedNotification($evaluation));
            }
        });

        return redirect()
            ->route('umkm.evaluations.create', $agreement)
            ->with('success', 'Evaluasi kandidat berhasil dikirim.');
    }
}