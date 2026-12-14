<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status lamaran kandidat.
 * Nilai yang disimpan di kolom applications.status dan application_status_histories.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum ApplicationStatus: string
{
    use HasTampilan;

    #[Tampilan('Menunggu Keputusan', 'warn')]
    case Pending = 'pending';
    #[Tampilan('Terpilih Sementara', 'pur')]
    case Shortlisted = 'shortlisted';
    #[Tampilan('Diterima', 'ok')]
    case Accepted = 'accepted';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
    #[Tampilan('Dibatalkan', 'grey')]
    case Cancelled = 'cancelled';
}
