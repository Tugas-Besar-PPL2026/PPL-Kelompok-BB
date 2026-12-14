<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status verifikasi akun UMKM.
 * Nilai yang disimpan di kolom umkm_profiles.verification_status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum VerificationStatus: string
{
    use HasTampilan;

    #[Tampilan('Menunggu Pemeriksaan', 'warn')]
    case Pending = 'pending';
    #[Tampilan('Terverifikasi', 'ok')]
    case Verified = 'verified';
    #[Tampilan('Ditolak', 'bad')]
    case Rejected = 'rejected';
}
