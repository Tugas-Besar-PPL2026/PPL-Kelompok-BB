<?php

namespace App\Http\Requests;

use App\Models\Agreement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * [PBI-29 / FR-13] Validasi form Laporkan Progres Pekerjaan.
 *
 * Aturan (BR-29-04, BR-29-06): persentase wajib, bilangan bulat 0-100; catatan wajib, 1-2000 karakter
 * (dihitung per karakter; spasi tepi sudah dibuang middleware TrimStrings).
 * Hak akses: AgreementPolicy::respond, sama seperti halaman detail PBI-26 (bukan pemilik -> 403, K-04).
 */
class ProgressUpdateRequest extends FormRequest
{
    public const MAX_NOTE = 2000;

    public function authorize(): bool
    {
        $agreement = $this->route('agreement');

        return $agreement instanceof Agreement && Gate::allows('respond', $agreement);
    }

    public function rules(): array
    {
        return [
            'percentage' => ['required', 'integer', 'between:0,100'],
            'note' => ['required', 'string', 'max:'.self::MAX_NOTE],
        ];
    }

    public function messages(): array
    {
        return [
            'percentage.required' => 'Persentase penyelesaian wajib diisi.',
            'percentage.integer' => 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.',
            'percentage.between' => 'Persentase penyelesaian harus berupa bilangan bulat antara 0 sampai 100.',
            'note.required' => 'Catatan progres wajib diisi.',
            'note.max' => 'Catatan progres maksimal 2000 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'percentage' => 'Persentase penyelesaian',
            'note' => 'Catatan progres',
        ];
    }

    public function percentageValue(): int
    {
        return (int) $this->validated('percentage');
    }

    public function noteValue(): string
    {
        return (string) $this->validated('note');
    }
}
