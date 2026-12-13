<?php

namespace App\Http\Requests;

use App\Services\ProjectService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** [PBI-23] Validasi Tutup Proyek: hanya pemilik proyek, alasan wajib dari pilihan yang tersedia. */
class CloseProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('project'));

        return true;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', Rule::in(ProjectService::CLOSE_REASONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Pilih alasan penutupan.',
            'alasan.in' => 'Pilih alasan penutupan.',
        ];
    }
}
