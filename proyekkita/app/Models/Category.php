<?php

namespace App\Models;

use App\Models\Concerns\HasActiveFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel categories.
 * Kategori proyek yang dikelola admin. Kategori dinonaktifkan (is_active = false), bukan dihapus.
 */
class Category extends Model
{
    use HasActiveFlag;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'is_active',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
