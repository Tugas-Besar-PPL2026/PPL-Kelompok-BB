<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCandidateProfile;
use App\Http\Requests\CandidateExperienceRequest;
use App\Models\Experience;
use App\Services\CandidateExperienceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CandidateExperienceController extends Controller
{
    use HandlesCandidateProfile;

    public function __construct(private CandidateExperienceService $candidateExperiences) {}

    public function edit(Request $request)
    {
        return $this->profileEditPage($request);
    }

    public function store(CandidateExperienceRequest $request)
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('update', $profile);

        $experience = $this->candidateExperiences->store($profile, $request->validated());

        return $this->savedResponse($request, 'kandidat.profil.edit', 'Pengalaman kerja berhasil ditambahkan.', ['experience' => $experience]);
    }

    public function update(CandidateExperienceRequest $request, Experience $experience)
    {
        Gate::authorize('update', $experience);

        $updated = $this->candidateExperiences->update($experience, $request->validated());

        return $this->savedResponse($request, 'kandidat.profil.edit', 'Pengalaman kerja berhasil diperbarui.', ['experience' => $updated]);
    }

    public function destroy(Request $request, Experience $experience)
    {
        Gate::authorize('delete', $experience);

        $this->candidateExperiences->delete($experience);

        return $this->savedResponse($request, 'kandidat.profil.edit', 'Pengalaman kerja berhasil dihapus.');
    }
}
