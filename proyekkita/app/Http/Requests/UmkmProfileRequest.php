<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesProfileFields;
use Illuminate\Foundation\Http\FormRequest;

/** [PBI-01 / FR-02] Validasi profil usaha. Hanya akun UMKM yang boleh mengirim. */
class UmkmProfileRequest extends FormRequest
{
    use ValidatesProfileFields;

    public function authorize(): bool
    {
        return $this->user()?->isUmkm() ?? false;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'business_field' => ['required', 'string', 'max:100'],
            'description' => $this->longTextRules(1000),
            'contact_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'city' => $this->cityRules(),
            'address' => ['required', 'string', 'max:500'],
            // Wajib salah satu: NIB (13 digit) atau tautan usaha.
            'nib' => ['nullable', 'digits:13', 'required_without:business_link'],
            'business_link' => ['nullable', 'string', 'max:255', 'required_without:nib'],
        ];
    }

    public function messages(): array
    {
        return array_merge(
            [
                'business_name.required' => 'Nama usaha wajib diisi.',
                'business_name.max' => 'Nama usaha maksimal 150 karakter.',
                'business_field.required' => 'Bidang usaha wajib diisi.',
                'description.required' => 'Deskripsi usaha wajib diisi.',
                'description.max' => 'Deskripsi usaha maksimal 1000 karakter.',
                'contact_phone.required' => 'Nomor kontak wajib diisi.',
                'contact_phone.max' => 'Nomor kontak maksimal 20 karakter.',
                'contact_phone.regex' => 'Nomor kontak hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
                'address.required' => 'Alamat wajib diisi.',
                'address.max' => 'Alamat maksimal 500 karakter.',
                'nib.digits' => 'NIB harus terdiri dari 13 digit angka.',
                'nib.required_without' => 'Isi NIB atau tautan informasi usaha.',
                'business_link.max' => 'Tautan informasi usaha maksimal 255 karakter.',
                'business_link.required_without' => 'Isi tautan informasi usaha atau NIB.',
            ],
            $this->cityMessages('Kota')
        );
    }
}