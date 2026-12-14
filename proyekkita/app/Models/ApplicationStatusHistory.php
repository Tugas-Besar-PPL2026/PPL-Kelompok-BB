<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Model untuk tabel application_status_histories.
 * Satu catatan perubahan status lamaran beserta waktunya.
 */
class ApplicationStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'status',
        'note',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * [PBI-16] Satu entri linimasa Lamaran Saya. $isInitial: entri pertama lamaran (status awal Menunggu Keputusan).
     *
     * @return array{label: string, date: ?string, detail: ?string, note: ?string, noteLabel: string, dot: string}
     */
    public function timelineEntry(bool $isInitial): array
    {
        $note = trim((string) $this->note);

        return [
            'label' => $isInitial ? 'Lamaran dikirim' : Str::ucfirst(Str::lower($this->status->label())),
            'date' => $this->changed_at?->copy()->locale('id')->translatedFormat('j M Y, H.i'),
            'detail' => $isInitial ? 'Status awal: '.$this->status->label() : null,
            'note' => $note !== '' ? $note : null,
            'noteLabel' => $this->status === ApplicationStatus::Cancelled ? 'Catatan' : 'Catatan UMKM',
            'dot' => match (true) {
                $isInitial, $this->status === ApplicationStatus::Accepted => 'g',
                $this->status === ApplicationStatus::Rejected => 'r',
                $this->status === ApplicationStatus::Cancelled => 'w',
                default => '',
            },
        ];
    }
}
