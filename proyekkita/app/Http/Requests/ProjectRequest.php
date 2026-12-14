<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isUmkm() ?? false;
    }

    /** Browser mengirim baris baru textarea sebagai \r\n. Disamakan jadi \n agar isian yang tidak diubah tidak dianggap berubah. */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['description', 'expected_output'])
            ->filter(fn ($key) => is_string($this->input($key)))
            ->mapWithKeys(fn ($key) => [$key => str_replace("\r\n", "\n", $this->input($key))])
            ->all());
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'skills' => ['required', 'array', 'min:1'],
            'skills.*' => ['integer', Rule::exists('skills', 'id')->where('is_active', true)],
            'description' => ['required', 'string'],
            'expected_output' => ['required', 'string'],
            'application_deadline' => ['required', 'date', 'after:today'],
            'target_completion_date' => ['required', 'date', 'after:application_deadline'],
            'quota' => ['required', 'integer', 'min:1', 'max:1000'],
            'total_compensation' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'payment_method' => ['required', Rule::in(['sekali', 'bertahap'])],
            'terms' => ['required', 'array', 'min:1'],
            'terms.*.amount' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'terms.*.condition' => ['required', 'string', 'max:255'],
        ];
    }

    /** Aturan yang melibatkan beberapa termin sekaligus. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $terms = array_values($this->input('terms', []));
                $method = $this->input('payment_method');

                if ($method === 'sekali' && count($terms) !== 1) {
                    $validator->errors()->add('terms', 'Pembayaran sekali bayar hanya terdiri dari satu termin.');
                }

                if ($method === 'bertahap' && count($terms) < 2) {
                    $validator->errors()->add('terms', 'Pembayaran bertahap minimal terdiri dari dua termin.');
                }

                // Jumlah termin baru dibandingkan kalau total kompensasi dan nominal tiap termin sudah valid.
                if ($validator->errors()->hasAny(['total_compensation', 'terms.*.amount'])) {
                    return;
                }

                $sum = collect($terms)->sum(fn ($term) => (float) ($term['amount'] ?? 0));

                if (round($sum, 2) !== round((float) $this->input('total_compensation'), 2)) {
                    $validator->errors()->add('terms', 'Jumlah nominal termin harus sama dengan total kompensasi.');
                }
            },
        ];
    }

    /** Pesan error ada di lang/id/proyek.php. */
    public function messages(): array
    {
        return trans('proyek.messages', [], 'id');
    }

    /** Nama kolom yang tampil di pesan error ada di lang/id/proyek.php. */
    public function attributes(): array
    {
        return trans('proyek.attributes', [], 'id');
    }
}
