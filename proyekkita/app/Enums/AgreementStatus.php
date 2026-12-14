<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status kesepakatan pekerjaan.
 * Nilai yang disimpan di kolom agreements.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum AgreementStatus: string
{
    use HasTampilan;

    #[Tampilan('Draf', 'grey')]
    case Draft = 'draft';
    #[Tampilan('Menunggu Persetujuan', 'warn')]
    case Sent = 'sent';
    #[Tampilan('Aktif', 'ok')]
    case Active = 'active';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
    #[Tampilan('Selesai', 'ok')]
    case Completed = 'completed';
    #[Tampilan('Dibatalkan', 'grey')]
    case Cancelled = 'cancelled';
}
