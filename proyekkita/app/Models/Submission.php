<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\SubmissionReviewMessages;

/**
 * Model untuk tabel submissions.
 * Satu versi hasil pekerjaan yang diserahkan kandidat beserta status peninjauannya.
 */
class Submission extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'agreement_id',
        'version_number',
        'file_path',
        'result_link',
        'description',
        'status',
        'submitted_at',
        // PBI-32: hasil peninjauan UMKM
        'review_note',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(RevisionRequest::class);
    }

    /** [PBI-31] Nama berkas hasil pekerjaan, atau null kalau versi ini tanpa berkas. */
    public function fileName(): ?string
    {
        return filled($this->file_path)
            ? basename((string) $this->file_path)
            : null;
    }

    /**
     * [PBI-32] Menentukan apakah versi ini masih menunggu tinjauan UMKM.
     */
    public function isAwaitingReview(): bool
    {
        return $this->status === SubmissionStatus::Submitted;
    }

    /**
 * [PBI-32] Menghasilkan alasan jika submission tidak dapat ditinjau.
 */

    
public function reviewBlockReason(): ?string
{
    return match ($this->status) {
        SubmissionStatus::Submitted => null,

        SubmissionStatus::Approved => str_replace(
            ':version',
            (string) $this->version_number,
            SubmissionReviewMessages::MSG_ALREADY_APPROVED
        ),

        SubmissionStatus::RevisionRequested => str_replace(
            ':version',
            (string) $this->version_number,
            SubmissionReviewMessages::MSG_WAITING_REVISION
        ),
    };
}

    /** [PBI-32 / PBI-33] Catatan UMKM: catatan revisi terbaru, atau catatan persetujuan. Null kalau kosong. */
    public function note(): ?string
    {
        $note = $this->revisionRequests->first()?->note ?? $this->review_note;

        return filled($note) ? $note : null;
    }
}
