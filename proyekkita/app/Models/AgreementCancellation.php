<?php

namespace App\Models;

use App\Enums\CancellationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel agreement_cancellations.
 * Pengajuan pembatalan kesepakatan. Pembatalan baru berlaku jika pihak lain menyetujuinya.
 */
class AgreementCancellation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'agreement_id',
        'requested_by',
        'reason',
        'status',
        'response_note', // [PBI-28] catatan tanggapan pihak lain
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CancellationStatus::class,
            'responded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** [PBI-28] Masih menunggu tanggapan pihak lain. */
    public function isPending(): bool
    {
        return $this->status === CancellationStatus::Pending;
    }

    /** [PBI-27/28] Pengguna ini yang mengajukan permintaan pembatalan. */
    public function isRequestedBy(User $user): bool
    {
        return (int) $this->requested_by === (int) $user->id;
    }

    /** [PBI-28] Mencatat tanggapan pihak lain: status Disetujui/Ditolak, catatan, dan waktunya. */
    public function respond(CancellationStatus $status, ?string $note): void
    {
        $this->status = $status;
        $this->response_note = $note;
        $this->responded_at = now();
        $this->save();
    }
}
