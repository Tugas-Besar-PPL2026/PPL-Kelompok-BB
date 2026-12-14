<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CandidateProfile;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Bagian yang sama di halaman Profil & Portofolio kandidat (keterampilan, pengalaman, portofolio).
 * Dipakai CandidateSkillController, CandidateExperienceController, dan CandidatePortfolioController.
 */
trait HandlesCandidateProfile
{
    /** Profil kandidat yang login beserta keterampilan, pengalaman, dan portofolionya (urut id). Selain kandidat = 403. */
    protected function loadedCandidateProfile(Request $request): ?CandidateProfile
    {
        abort_unless($request->user()?->isKandidat(), 403);

        return $request->user()->candidateProfile?->load([
            'skills' => fn ($q) => $q->orderBy('skills.id'),
            'experiences' => fn ($q) => $q->orderBy('experiences.id'),
            'portfolios' => fn ($q) => $q->orderBy('portfolios.id'),
        ]);
    }

    /** Halaman Profil (keterampilan dan pengalaman kerja). ?ubah_pengalaman={id} membuka form ubah pengalaman. */
    protected function profileEditPage(Request $request): View
    {
        $profile = $this->loadedCandidateProfile($request);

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

    /** Profil milik kandidat yang login. Kandidat yang belum mengisi data diri mendapat 403. */
    protected function resolveProfile(Request $request): CandidateProfile
    {
        $profile = $request->user()?->candidateProfile;
        abort_if(! $profile, 403, 'Lengkapi data diri terlebih dahulu.');

        return $profile;
    }

    /**
     * Setelah data disimpan: respons JSON untuk permintaan AJAX (201 untuk tambah, 200 untuk ubah/hapus),
     * atau kembali ke halaman $route dengan pesan sukses.
     */
    protected function savedResponse(Request $request, string $route, string $message, array $data = []): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message] + $data, $request->isMethod('post') ? 201 : 200);
        }

        return redirect()->route($route)->with('success', $message);
    }
}
