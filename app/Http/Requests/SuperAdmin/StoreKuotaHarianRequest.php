<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class StoreKuotaHarianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal'      => ['required', 'date'],
            'kuota_servis' => ['required', 'integer', 'min:0', 'max:300'],
            'kuota_cuci'   => ['required', 'integer', 'min:0', 'max:300'],
            'is_open'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required'      => 'Tanggal operasional wajib dipilih.',
            'kuota_servis.required' => 'Kapasitas kuota servis wajib diisi.',
            'kuota_servis.min'      => 'Kuota servis minimal 0.',
            'kuota_cuci.required'   => 'Kapasitas kuota cuci wajib diisi.',
            'kuota_cuci.min'        => 'Kuota cuci minimal 0.',
        ];
    }
}
