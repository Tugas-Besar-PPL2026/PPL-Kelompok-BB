<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * [PBI-28] Validasi panel "Tanggapan Anda" pada halaman Permintaan Pembatalan Kesepakatan (mockup 4.5.27).
 *  - keputusan : setujui | tolak (wajib dipilih)
 *  - catatan   : opsional saat menyetujui, WAJIB saat menolak; maksimal 1000 karakter
 * Hak akses: salah satu pihak kesepakatan (AgreementPolicy::participate). Aturan "bukan pengaju sendiri"
 * diperiksa di AgreementCancellationService agar pesannya spesifik.
 */
class CancellationResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('participate', $this->route('agreement')) ?? false;
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', Rule::in(['setujui', 'tolak'])],
            'catatan' => [
                Rule::requiredIf(fn () => $this->input('keputusan') === 'tolak'),
                'nullable', 'string', 'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'keputusan.required' => 'Pilih tanggapan terlebih dahulu.',
            'keputusan.in' => 'Tanggapan tidak dikenali.',
            'catatan.required' => 'Catatan tanggapan wajib diisi saat menolak pembatalan.',
            'catatan.max' => 'Catatan tanggapan maksimal 1000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('catatan');
        $this->merge(['catatan' => is_string($note) ? trim($note) : $note]);
    }

    public function approving(): bool
    {
        return $this->validated('keputusan') === 'setujui';
    }

    public function note(): string
    {
        return trim((string) $this->validated('catatan'));
    }
}
