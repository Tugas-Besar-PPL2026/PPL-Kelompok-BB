<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;

/** [PBI-23 / FR-06] UMKM menutup proyek yang sedang dipublikasikan dari modal di Proyek Saya. */
class ProjectClosureController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function __invoke(CloseProjectRequest $request, Project $project)
    {
        $notified = $this->projects->close($project, $request->validated('alasan'));

        if ($notified === null) {
            return redirect()->route('umkm.proyek.index')
                ->with('error', 'Proyek ini sudah ditutup atau belum dipublikasikan.');
        }

        return redirect()->route('umkm.proyek.index')->with('success', $notified > 0
            ? "Proyek ditutup. {$notified} pelamar yang belum diputuskan diberi tahu."
            : 'Proyek ditutup.');
    }
}
