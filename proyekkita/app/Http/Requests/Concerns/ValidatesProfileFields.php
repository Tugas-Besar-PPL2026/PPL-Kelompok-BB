<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;

trait ValidatesProfileFields
{
    /**
     * @return array<int, string>
     */
    protected function cityRules(): array
    {
        return ['required', 'string', 'max:100'];
    }

    /**
     * @return array<int, string>
     */
    protected function longTextRules(int $max = 1000): array
    {
        return ['required', 'string', "max:{$max}"];
    }

    /**
     * @return array<string, string>
     */
    protected function cityMessages(string $label = 'Kota'): array
    {
        return [
            'city.required' => "{$label} wajib diisi.",
            'city.max' => "{$label} maksimal 100 karakter.",
        ];
    }

    protected function validateAuthenticImage(string $attribute, mixed $value, callable $fail, string $message): void
    {
        if ($value instanceof UploadedFile && @getimagesize($value->getRealPath()) === false) {
            $fail($message);
        }
    }

    protected function withValidatorHook(Validator $validator): void
    {
        // Hook opsional untuk konsistensi FormRequest.
    }
}