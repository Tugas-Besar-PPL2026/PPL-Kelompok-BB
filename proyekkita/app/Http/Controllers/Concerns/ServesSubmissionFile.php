<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Agreement;
use App\Models\Submission;
use App\Services\SubmissionFileService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * [PBI-31 / PBI-32] Unduh berkas suatu versi hasil pekerjaan, dipakai route kandidat dan route UMKM.
 * Versi milik kesepakatan lain atau tanpa izin unduh menghasilkan 404 (BR-31-02).
 */
trait ServesSubmissionFile
{
    /** @param  array{url: string, label: string}  $back  tujuan tombol kembali di halaman "berkas tidak ditemukan" */
    private function submissionFile(Agreement $agreement, Submission $submission, array $back): Response
    {
        abort_unless((int) $submission->agreement_id === (int) $agreement->id, 404);
        abort_unless(Gate::allows('download', $submission), 404);

        return app(SubmissionFileService::class)->downloadOrMissing($submission, $back);
    }
}
