<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Http\Requests\CandidateExperienceRequest;
use App\Models\Agreement;
use App\Models\CandidateProfile;
use App\Models\Evaluation;
use App\Models\Experience;
use App\Models\Skill;
use App\Services\CandidateExperienceService;
use App\Services\RatingSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CandidateExperienceController extends Controller
{
    public function __construct(
        private CandidateExperienceService $candidateExperiences,
        private RatingSummaryService $ratingSummary,
    ) {}

    public function history(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->isKandidat(), 403);

        $profile = $user->candidateProfile?->load([
            'experiences' => fn ($q) => $q->orderByDesc('id'),
        ]);

        $ratingStats = $this->ratingSummary->forReviewee($user->id);

        $agreements = Agreement::with([
            'application.project.umkmProfile',
            'evaluations',
        ])
            ->whereHas('application', function ($q) use ($user, $profile) {
                $q->where('candidate_user_id', $user->id);
                if ($profile) {
                    $q->orWhere('candidate_profile_id', $profile->id);
                }
            })
            ->where(function ($q) {
                $q->where('status', AgreementStatus::Completed->value)
                    ->orWhere('status', AgreementStatus::Completed);
            })
            ->latest('id')
            ->get();

        $completedItems = $agreements->map(function (Agreement $agreement) use ($user) {
            $umkmEval = $agreement->evaluations
                ->where('reviewee_id', $user->id)
                ->sortByDesc('id')
                ->first();

            $umkmName = $agreement->application?->project?->umkmProfile?->business_name
                ?? $agreement->application?->project?->umkmProfile?->user?->name
                ?? 'UMKM';

            return [
                'agreement' => $agreement,
                'project_title' => $agreement->application?->project?->title ?? ($agreement->scope ?? 'Proyek'),
                'umkm_name' => $umkmName,
                'rating' => $umkmEval?->rating,
                'comment' => $umkmEval?->comment,
                'period' => $agreement->deadline
                    ? \Illuminate\Support\Carbon::parse($agreement->deadline)->translatedFormat('d M Y')
                    : '',
                'latest_label' => $agreement->deadline
                    ? \Illuminate\Support\Carbon::parse($agreement->deadline)->translatedFormat('M Y')
                    : now()->translatedFormat('M Y'),
            ];
        });

        $givenEvaluations = Evaluation::with(['agreement.application.project', 'reviewee.umkmProfile'])
            ->where('reviewer_id', $user->id)
            ->latest('id')
            ->get();

        $latestExperience = $completedItems->first();

        return view('kandidat.riwayat.index', [
            'user' => $user,
            'profile' => $profile,
            'ratingStats' => $ratingStats,
            'completedItems' => $completedItems,
            'givenEvaluations' => $givenEvaluations,
            'experiences' => $profile?->experiences ?? collect(),
            'latestExperience' => $latestExperience,
            'activeTab' => $request->query('tab', 'riwayat') === 'evaluasi' ? 'evaluasi' : 'riwayat',
        ]);
    }

    public function edit(Request $request)
    {
        abort_unless($request->user()?->isKandidat(), 403);

        $profile = $request->user()->candidateProfile?->load([
            'skills' => fn ($q) => $q->orderBy('skills.id'),
            'experiences' => fn ($q) => $q->orderBy('experiences.id'),
            'portfolios' => fn ($q) => $q->orderBy('portfolios.id'),
        ]);

        $experiences = $profile?->experiences ?? collect();
        $editingExp = $request->filled('ubah_pengalaman')
            ? $experiences->firstWhere('id', (int) $request->query('ubah_pengalaman'))
            : null;

        return view('kandidat.profil.edit', [
            'profile' => $profile,
            'skills' => Skill::active()->orderBy('id')->get(),
            'selectedSkills' => $profile?->skills ?? collect(),
            'experiences' => $experiences,
            'editingExp' => $editingExp,
            'portfolios' => $profile?->portfolios ?? collect(),
            'searchQuery' => (string) $request->query('q', ''),
        ]);
    }

    public function store(CandidateExperienceRequest $request)
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('update', $profile);

        $experience = $this->candidateExperiences->store($profile, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Pengalaman kerja berhasil ditambahkan.',
                'experience' => $experience,
            ], 201);
        }

        return redirect()->route('kandidat.profil.edit')->with('success', 'Pengalaman kerja berhasil ditambahkan.');
    }

    public function update(CandidateExperienceRequest $request, Experience $experience)
    {
        Gate::authorize('update', $experience);

        $updated = $this->candidateExperiences->update($experience, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Pengalaman kerja berhasil diperbarui.',
                'experience' => $updated,
            ]);
        }

        return redirect()->route('kandidat.profil.edit')->with('success', 'Pengalaman kerja berhasil diperbarui.');
    }

    public function destroy(Request $request, Experience $experience)
    {
        Gate::authorize('delete', $experience);

        $this->candidateExperiences->delete($experience);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Pengalaman kerja berhasil dihapus.',
            ]);
        }

        return redirect()->route('kandidat.profil.edit')->with('success', 'Pengalaman kerja berhasil dihapus.');
    }

    private function resolveProfile(Request $request): CandidateProfile
    {
        $profile = $request->user()?->candidateProfile;
        abort_if(! $profile, 403, 'Lengkapi data diri terlebih dahulu.');

        return $profile;
    }
}