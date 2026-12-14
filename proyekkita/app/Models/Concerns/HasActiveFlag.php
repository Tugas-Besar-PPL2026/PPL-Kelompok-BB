<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Data master yang bisa dinonaktifkan lewat kolom is_active (kategori dan keterampilan).
 * Data nonaktif tidak dihapus, hanya tidak bisa dipilih untuk data baru.
 */
trait HasActiveFlag
{
    /** Dipanggil otomatis oleh Eloquent saat model dibuat: kolom is_active dibaca sebagai boolean. */
    public function initializeHasActiveFlag(): void
    {
        $this->mergeCasts(['is_active' => 'boolean']);
    }

    /** Data master nonaktif tidak dapat dipilih untuk data baru. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
