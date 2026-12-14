<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [PBI-27] Validasi dialog "Ajukan Pembatalan Kesepakatan" (mockup 4.5.26).
 *  - alasan_pembatalan : wajib, 10–1000 karakter; spasi saja dianggap kosong
 * Hak akses: UMKM pemilik proyek atau kandidat pemilik lamaran (AgreementPolicy::participate), selain itu 404.
 * Nama field dibuat khusus agar error-nya tidak tertukar dengan form lain di halaman detail.
 */
class AgreementCancellationRequest extends FormRequest
{
    /** Penanda agar dialog dibuka ulang otomatis bila validasi gagal. */
    protected $errorBag = 'pembatalan';

    /**
     * Bukan pihak kesepakatan -> 404 (TC-PBI27-015), supaya keberadaan kesepakatan milik orang lain tidak terungkap.
     * Admin sudah ditolak 403 oleh middleware peran sebelum sampai ke sini (TC-PBI27-013).
     */
    public function authorize(): bool
    {
        abort_unless($this->user()?->can('participate', $this->route('agreement')), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'alasan_pembatalan' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 10 karakter.',
            'alasan_pembatalan.max' => 'Alasan pembatalan maksimal 1000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $reason = $this->input('alasan_pembatalan');
        $this->merge(['alasan_pembatalan' => is_string($reason) ? trim($reason) : $reason]);
    }

    public function reason(): string
    {
        return (string) $this->validated('alasan_pembatalan');
    }
}
