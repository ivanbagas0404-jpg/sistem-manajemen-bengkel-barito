<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\Kendaraan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreKendaraanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plate_number' => Kendaraan::formatPlate($this->input('plate_number')),
            'brand'        => strtoupper(trim((string) $this->input('brand'))),
            'vehicle_name' => trim((string) $this->input('vehicle_name')),
            'jumlah_roda'  => (int) $this->input('jumlah_roda', 4),
            'is_primary'   => $this->boolean('is_primary'),
        ]);
    }

    public function rules(): array
    {
        return [
            'user_id'           => ['required', 'exists:users,id'],
            'plate_number'      => ['required', 'string', 'max:20', Rule::unique('kendaraans', 'plate_number')],
            'jumlah_roda'       => ['required', 'in:2,4'],
            'tipe_kendaraan_id' => ['nullable', 'exists:tipe_kendaraans,id'],
            'brand'             => ['required', 'string', 'max:100'],
            'vehicle_name'      => ['required', 'string', 'max:150'],
            'vehicle_type'      => ['nullable', 'string', 'max:100'],
            'fuel_type'         => ['nullable', 'string', 'max:50'],
            'transmission'      => ['nullable', 'string', 'max:50'],
            'year'              => ['nullable', 'string', 'max:10'],
            'color'             => ['nullable', 'string', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:500'],
            'is_primary'        => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required'      => 'Pemilik kendaraan wajib dipilih.',
            'plate_number.required' => 'Nomor polisi (TNKB) wajib diisi.',
            'plate_number.unique'   => 'Nomor polisi tersebut sudah terdaftar pada unit kendaraan lain.',
            'brand.required'        => 'Merek pabrikan kendaraan wajib diisi.',
            'vehicle_name.required' => 'Model atau varian kendaraan wajib diisi.',
        ];
    }
}
