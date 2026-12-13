<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * [PBI-28] Validasi panel "Tanggapan Anda" pada halaman Permintaan Pembatalan Kesepakatan (mockup 4.5.27).
 *  - decision : approved | rejected (wajib dipilih). Nilai lain (mis. "cancelled") ditolak (TC-PBI28-012).
 *  - catatan  : opsional saat menyetujui, WAJIB saat menolak; maksimal 1000 karakter (TC-PBI28-005).
 * Hanya kedua kolom ini yang dibaca. Kolom tambahan (requested_by, responded_at, status, ...) diabaikan:
 * pengaju tidak berubah, waktu tanggapan diisi waktu server, status ditentukan dari decision.
 * Hak akses: salah satu pihak kesepakatan; selain itu 404 (TC-PBI28-011). Aturan "bukan pengaju sendiri"
 * diperiksa di AgreementCancellationService agar pesannya spesifik.
 */
class CancellationResponseRequest extends FormRequest
{
    public const APPROVE = 'approved';
    public const REJECT = 'rejected';

    public const DECISION_MESSAGE = 'Pilih keputusan tanggapan.';

    public function authorize(): bool
    {
        // Bukan pihak kesepakatan: 404 agar keberadaan kesepakatan tidak terungkap.
        abort_unless($this->user()?->can('participate', $this->route('agreement')), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([self::APPROVE, self::REJECT])],
            'catatan' => [
                Rule::requiredIf(fn () => $this->input('decision') === self::REJECT),
                'nullable', 'string', 'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => self::DECISION_MESSAGE,
            'decision.in' => self::DECISION_MESSAGE,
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
        return $this->validated('decision') === self::APPROVE;
    }

    public function note(): string
    {
        return trim((string) $this->validated('catatan'));
    }
}
