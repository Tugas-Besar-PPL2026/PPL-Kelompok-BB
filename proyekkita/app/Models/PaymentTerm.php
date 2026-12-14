<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel payment_terms.
 * Satu termin pembayaran proyek: urutan termin, nominal, dan kondisi pembayarannya.
 */
class PaymentTerm extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'term_number',
        'amount',
        'condition',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'term_number' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** [PBI-34] Termin ini milik proyek dari kesepakatan tersebut. */
    public function isPartOf(Agreement $agreement): bool
    {
        $projectId = $agreement->application?->project_id;

        return $projectId !== null && (int) $this->project_id === (int) $projectId;
    }

    /**
     * [PBI-35] Satu baris halaman Pembayaran kandidat untuk termin ini.
     * Termin yang belum dibayar pada kesepakatan yang dibatalkan ditampilkan sebagai Dibatalkan.
     */
    public function rowFor(Agreement $agreement, ?Payment $payment): array
    {
        $status = $payment?->status ?? PaymentStatus::Pending;

        if ($status === PaymentStatus::Pending && $agreement->status === AgreementStatus::Cancelled) {
            $status = PaymentStatus::Cancelled;
        }

        return [
            'agreement' => $agreement,
            'term' => $this,
            'payment' => $payment,
            'status' => $status,
            'amount' => (float) ($payment?->amount ?? $this->amount),
        ];
    }

    /** [PBI-34] Isian pembayaran berstatus Dibayar untuk termin ini (tanpa bukti transfer). */
    public function paidPayload(Agreement $agreement, array $data): array
    {
        return [
            'agreement_id' => $agreement->id,
            'payment_term_id' => $this->id,
            'amount' => $this->amount,
            'status' => PaymentStatus::Paid,
            'paid_at' => $data['paid_at'],
            'reference_number' => $data['reference_number'] ?? null,
            'candidate_note' => null,
        ];
    }
}
