<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCandidateProfile;
use App\Http\Requests\CandidatePortfolioRequest;
use App\Models\Portfolio;
use App\Services\CandidatePortfolioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CandidatePortfolioController extends Controller
{
    use HandlesCandidateProfile;

    public function __construct(private CandidatePortfolioService $candidatePortfolios) {}

    public function edit(Request $request)
    {
        $profile = $this->loadedCandidateProfile($request);

        $portfolios = $profile?->portfolios ?? collect();
        $editingPortfolio = $request->filled('ubah_portofolio')
            ? $portfolios->firstWhere('id', (int) $request->query('ubah_portofolio'))
            : null;

        return view('kandidat.profil.portofolio', [
            'profile' => $profile,
            'selectedSkills' => $profile?->skills ?? collect(),
            'experiences' => $profile?->experiences ?? collect(),
            'portfolios' => $portfolios,
            'portfolioItems' => $this->candidatePortfolios->formatItems($portfolios),
            'editingPortfolio' => $editingPortfolio,
        ]);
    }

    public function store(CandidatePortfolioRequest $request)
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('update', $profile);

        $portfolio = $this->candidatePortfolios->store(
            $profile,
            $request->validated(),
            $request->file('file'),
        );

        return $this->savedResponse($request, 'kandidat.profil.portofolio', 'Portofolio berhasil ditambahkan.', ['portfolio' => $portfolio]);
    }

    public function update(CandidatePortfolioRequest $request, Portfolio $portfolio)
    {
        Gate::authorize('update', $portfolio);

        $updated = $this->candidatePortfolios->update(
            $portfolio,
            $request->validated(),
            $request->file('file'),
            $request->boolean('remove_file'),
        );

        return $this->savedResponse($request, 'kandidat.profil.portofolio', 'Portofolio berhasil diperbarui.', ['portfolio' => $updated]);
    }

    public function destroy(Request $request, Portfolio $portfolio)
    {
        Gate::authorize('delete', $portfolio);

        $this->candidatePortfolios->delete($portfolio);

        return $this->savedResponse($request, 'kandidat.profil.portofolio', 'Portofolio berhasil dihapus.');
    }

    public function file(Portfolio $portfolio): Response
    {
        Gate::authorize('view', $portfolio);

        $file = $this->candidatePortfolios->locateFile($portfolio);
        abort_if($file === null, 404, 'Dokumen portofolio tidak ditemukan.');

        $name = basename($file['path']);
        $headers = ['X-Content-Type-Options' => 'nosniff'];
        $disk = Storage::disk($file['disk']);
        $mime = $disk->mimeType($file['path']) ?: '';

        if ($mime === 'application/pdf' || in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            return $disk->response($file['path'], $name, $headers);
        }

        return $disk->download($file['path'], $name, $headers);
    }
}
