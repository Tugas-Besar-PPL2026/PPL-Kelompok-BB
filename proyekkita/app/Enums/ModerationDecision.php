<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Keputusan admin saat memeriksa proyek.
 * Nilai yang disimpan di kolom project_moderations.decision, lengkap dengan label dan warna badge untuk tampilan.
 */
enum ModerationDecision: string
{
    use HasTampilan;

    #[Tampilan('Disetujui', 'ok')]
    case Approved = 'approved';
    #[Tampilan('Minta Perbaikan', 'warn')]
    case RevisionRequested = 'revision_requested';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
}
