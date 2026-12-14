<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status proyek, mulai dari draf hingga ditutup.
 * Nilai yang disimpan di kolom projects.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum ProjectStatus: string
{
    use HasTampilan;

    #[Tampilan('Draf', 'grey')]
    case Draft = 'draft';
    #[Tampilan('Menunggu Moderasi', 'info')]
    case PendingReview = 'pending_review';
    #[Tampilan('Perlu Perbaikan', 'warn')]
    case RevisionRequested = 'revision_requested';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
    #[Tampilan('Dipublikasikan', 'ok')]
    case Published = 'published';
    #[Tampilan('Ditutup', 'grey')]
    case Closed = 'closed';
}
