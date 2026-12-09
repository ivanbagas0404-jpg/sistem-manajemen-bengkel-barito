<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDefaultQuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'default_kuota_servis' => ['required', 'integer', 'min:0', 'max:300'],
            'default_kuota_cuci'   => ['required', 'integer', 'min:0', 'max:300'],
            'auto_close_when_full' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'default_kuota_servis.required' => 'Kuota standar servis wajib diisi.',
            'default_kuota_cuci.required'   => 'Kuota standar cuci wajib diisi.',
        ];
    }
}
