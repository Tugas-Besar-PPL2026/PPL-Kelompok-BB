<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status peninjauan hasil pekerjaan.
 * Nilai yang disimpan di kolom submissions.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum SubmissionStatus: string
{
    use HasTampilan;

    #[Tampilan('Menunggu Tinjauan', 'info')]
    case Submitted = 'submitted';
    #[Tampilan('Disetujui', 'ok')]
    case Approved = 'approved';
    #[Tampilan('Perlu Revisi', 'warn')]
    case RevisionRequested = 'revision_requested';
}
