<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Evaluation;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\EvaluationService;
use App\Support\AgreementHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CandidateEvaluationController extends Controller
{
    public function __construct(private EvaluationService $evaluations) {}

    public function index()
    {
        $user = Auth::user();

        return view('umkm.evaluations.index', [
            'umkmProfile' => UmkmProfile::where('user_id', $user->id)->first(),
            'items' => $this->evaluations->umkmRows($user->id),
        ]);
    }

    public function create(Agreement $agreement)
    {
        $user = Auth::user();

        if (AgreementHeader::party($agreement, true)['user_id'] !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kesepakatan ini.');
        }

        $models = AgreementHeader::models($agreement);
        $candidateUserId = AgreementHeader::party($agreement, false)['user_id'];
        $candidate = $candidateUserId ? User::find($candidateUserId) : null;

        return view('umkm.evaluations.create', [
            'agreement' => $agreement,
            'candidate' => $candidate,
            'candidateName' => $models['candidate']?->displayName() ?? ($candidate?->name ?? '-'),
            'project' => $models['project'],
            'umkmProfile' => UmkmProfile::where('user_id', $user->id)->first(),
            'existingEvaluation' => $this->evaluations->given($agreement->id, $user->id),
            'isCompleted' => $this->evaluations->isCompleted($agreement),
            'otherEvaluations' => $this->evaluations->umkmRows($user->id, $agreement, false),
        ]);
    }

    public function store(Request $request, Agreement $agreement)
    {
        $user = Auth::user();

        if (AgreementHeader::party($agreement, true)['user_id'] !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengevaluasi kesepakatan ini.');
        }

        if (! $this->evaluations->isCompleted($agreement)) {
            return back()
                ->withInput()
                ->withErrors(['status' => 'Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus Selesai.']);
        }

        if ($this->evaluations->given($agreement->id, $user->id)) {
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

        $candidateUserId = AgreementHeader::party($agreement, false)['user_id'];

        DB::transaction(fn () => Evaluation::create([
            'agreement_id' => $agreement->id,
            'reviewer_id' => $user->id,
            'reviewee_id' => $candidateUserId,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? '',
        ]));

        $this->notifyCandidate($candidateUserId);

        return redirect()
            ->route('umkm.kesepakatan.evaluasi.create', $agreement)
            ->with('success', 'Evaluasi kandidat berhasil dikirim.');
    }

    /** Notifikasi ke kandidat bahwa UMKM sudah memberi evaluasi. Kegagalan hanya dicatat di log. */
    private function notifyCandidate(?int $candidateUserId): void
    {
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
    }
}