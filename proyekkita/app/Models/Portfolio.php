<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel portfolios.
 * Satu portofolio kandidat berupa tautan dan/atau dokumen.
 */
class Portfolio extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'candidate_profile_id',
        'title',
        'description',
        'link',
        'file_path',
    ];

    public function candidateProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class);
    }

    /** [PBI-05] Nama berkas portofolio, atau null kalau tanpa berkas. */
    public function fileName(): ?string
    {
        return filled($this->file_path) ? basename($this->file_path) : null;
    }
}
