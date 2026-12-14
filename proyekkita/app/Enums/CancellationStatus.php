<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status pengajuan pembatalan kesepakatan.
 * Nilai yang disimpan di kolom agreement_cancellations.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum CancellationStatus: string
{
    use HasTampilan;

    #[Tampilan('Menunggu Tanggapan', 'warn')]
    case Pending = 'pending';
    #[Tampilan('Disetujui', 'ok')]
    case Approved = 'approved';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
}
