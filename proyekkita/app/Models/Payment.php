<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Support\AgreementPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel payments.
 * Catatan pembayaran satu termin. Transfer dilakukan di luar aplikasi; di sini hanya dicatat dan dikonfirmasi.
 */
class Payment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'agreement_id',
        'payment_term_id',
        'amount',
        'status',
        'paid_at',
        'reference_number',
        'proof_file',
        'candidate_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'paid_at' => 'date',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function paymentTerm(): BelongsTo
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    /** [PBI-34] Termin yang sudah dibayar atau sudah dikonfirmasi tidak boleh dicatat ulang. */
    public function isSettled(): bool
    {
        return in_array($this->status, [PaymentStatus::Paid, PaymentStatus::Confirmed], true);
    }

    /** [PBI-35 / PBI-36] Contoh: "Termin 2 sebesar Rp1.250.000", dipakai di pesan notifikasi. */
    public function termLabel(): string
    {
        return sprintf('Termin %d sebesar %s', $this->paymentTerm->term_number, AgreementPresenter::rupiah($this->amount));
    }
}
