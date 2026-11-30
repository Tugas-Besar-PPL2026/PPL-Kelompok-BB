<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Http\Requests\PublishedProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\Skill;
use App\Services\ProjectService;
use Illuminate\Support\Facades\Gate;

/**
 * [PBI-22 / FR-06] Ubah Proyek untuk proyek yang sudah dipublikasikan, mockup 4.5.17.
 * Status tetap Dipublikasikan, kompensasi dan termin dikunci, lamaran tidak diubah.
 */
class PublishedProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function edit(Project $project)
    {
        Gate::authorize('update', $project);
        abort_unless($project->status === ProjectStatus::Published, 403, 'Proyek ini hanya bisa diubah saat berstatus Dipublikasikan.');

        $project->load('category', 'skills', 'paymentTerms')->loadCount('applications');

        return view('umkm.proyek.perbarui', [
            'project' => $project,
            'categories' => Category::active()->orderBy('name')->get(),
            'skills' => Skill::active()->orderBy('name')->get(),
            'acceptedCount' => $project->applications()->where('status', ApplicationStatus::Accepted)->count(),
        ]);
    }

    public function update(PublishedProjectRequest $request, Project $project)
    {
        if (! $this->projects->updatePublished($project, $request->validated())) {
            return back()->with('warning', 'Tidak ada perubahan yang disimpan.');
        }

        return redirect()->route('umkm.proyek.index')->with('success', 'Perubahan proyek disimpan.');
    }
}
