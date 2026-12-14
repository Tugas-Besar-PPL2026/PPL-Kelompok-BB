<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * [PBI-22 / FR-06] Validasi Ubah Proyek untuk proyek yang sudah dipublikasikan.
 * Aturan isian sama dengan draf (PBI-9), tetapi kompensasi dan termin tidak ikut divalidasi karena dikunci,
 * tenggat lamaran hanya diperiksa kalau diubah, dan kuota tidak boleh kurang dari kandidat yang sudah diterima.
 * Pesan error dan nama kolom memakai milik ProjectRequest.
 */
class PublishedProjectRequest extends ProjectRequest
{
    /** Kolom yang dikunci setelah proyek dipublikasikan, jadi tidak ikut divalidasi. */
    private const LOCKED_FIELDS = ['total_compensation', 'payment_method', 'terms', 'terms.*.amount', 'terms.*.condition'];

    public function authorize(): bool
    {
        $project = $this->route('project');

        Gate::authorize('update', $project);
        abort_unless($project->status === ProjectStatus::Published, 403, 'Proyek ini hanya bisa diubah saat berstatus Dipublikasikan.');

        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');

        // Tenggat lama boleh sudah dekat atau lewat. Aturan "paling cepat besok" hanya berlaku kalau tenggatnya diganti.
        $deadline = ['required', 'date'];
        if ($this->input('application_deadline') !== $project->application_deadline?->format('Y-m-d')) {
            $deadline[] = 'after:today';
        }

        // Aturan kolom lain diambil dari ProjectRequest, tanpa kompensasi dan termin yang dikunci.
        return array_merge(
            Arr::except(parent::rules(), self::LOCKED_FIELDS),
            ['application_deadline' => $deadline]
        );
    }

    /** Kuota tidak boleh lebih kecil dari jumlah lamaran yang sudah diterima. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('quota')) {
                    return;
                }

                $accepted = $this->route('project')->applications()->where('status', ApplicationStatus::Accepted)->count();

                if ((int) $this->input('quota') < $accepted) {
                    $validator->errors()->add('quota', "Kuota tidak boleh kurang dari jumlah kandidat yang sudah diterima ({$accepted} orang).");
                }
            },
        ];
    }
}
