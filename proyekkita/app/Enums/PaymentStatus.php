<?php

namespace App\Enums;

use App\Enums\Attributes\Tampilan;
use App\Enums\Concerns\HasTampilan;

/**
 * Status pembayaran per termin (pembayaran dilakukan di luar aplikasi).
 * Nilai yang disimpan di kolom payments.status, lengkap dengan label dan warna badge untuk tampilan.
 */
enum PaymentStatus: string
{
    use HasTampilan;

    #[Tampilan('Belum Dibayar', 'grey')]
    case Pending = 'pending';
    #[Tampilan('Menunggu Konfirmasi', 'info')]
    case Paid = 'paid';
    #[Tampilan('Dikonfirmasi Diterima', 'ok')]
    case Confirmed = 'confirmed';
    #[Tampilan('Dilaporkan Belum Diterima', 'bad')]
    case Reported = 'reported';
    #[Tampilan('Dibatalkan', 'grey')]
    case Cancelled = 'cancelled';
}
