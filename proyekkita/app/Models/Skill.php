<?php

namespace App\Models;

use App\Models\Concerns\HasActiveFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Model untuk tabel skills.
 * Keterampilan yang dikelola admin, dipakai di profil kandidat dan kebutuhan proyek. Dinonaktifkan, bukan dihapus.
 */
class Skill extends Model
{
    use HasActiveFlag;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'is_active',
    ];

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_skill');
    }

    public function candidateProfiles(): BelongsToMany
    {
        return $this->belongsToMany(CandidateProfile::class, 'candidate_skill');
    }
}
