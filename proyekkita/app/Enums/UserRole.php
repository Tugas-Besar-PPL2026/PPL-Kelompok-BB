<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Peran pengguna.
 * Nilai yang disimpan di kolom users.role, lengkap dengan label dan warna badge untuk tampilan.
 */
enum UserRole: string
{
    use HasTampilan;

    #[Tampilan('Admin', 'info')]
    case Admin = 'admin';
    #[Tampilan('UMKM', 'info')]
    case Umkm = 'umkm';
    #[Tampilan('Kandidat', 'info')]
    case Kandidat = 'kandidat';
}
