<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadExcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:102400',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
                        $fail('File harus berformat Excel (.xlsx) atau CSV (.csv).');
                    }
                },
            ],
            'mode' => ['required', 'in:replace,upsert'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Silakan pilih file Excel (.xlsx) atau CSV untuk diunggah.',
            'file.max' => 'Ukuran file maksimal 100 MB.',
            'mode.required' => 'Pilih mode pemrosesan data.',
        ];
    }
}
