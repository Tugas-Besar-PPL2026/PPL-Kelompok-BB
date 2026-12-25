<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hanya UMKM pemilik proyek yang boleh mencatat pembayaran
        $pemilikId = $this->route('agreement')?->application?->project?->umkmProfile?->user_id;

        return $pemilikId !== null && (int) $pemilikId === (int) $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'payment_term_id' => ['required', 'integer', 'exists:payment_terms,id'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_term_id.required' => 'Pilih termin pembayaran terlebih dahulu.',
            'payment_term_id.exists' => 'Termin pembayaran tidak ditemukan.',
            'paid_at.required' => 'Tanggal transfer wajib diisi.',
            'paid_at.date' => 'Format tanggal transfer tidak valid.',
            'paid_at.before_or_equal' => 'Tanggal transfer tidak boleh melebihi hari ini.',
            'reference_number.max' => 'Nomor referensi maksimal 100 karakter.',
            'proof_file.required' => 'Bukti transfer wajib diunggah.',
            'proof_file.file' => 'Bukti transfer harus berupa berkas yang valid.',
            'proof_file.uploaded' => 'Bukti transfer gagal diunggah. Ukuran maksimal 5 MB.',
            'proof_file.mimes' => 'Bukti transfer harus berformat JPG, JPEG, PNG, atau PDF.',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ];
    }
}