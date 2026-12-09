<?php

namespace App\Http\Requests\SuperAdmin\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateNominalTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check() || Auth::check();
    }

    protected function prepareForValidation(): void
    {
        $cleanNum = fn ($val) => (int) preg_replace('/[^0-9]/', '', (string) ($val ?? 0));

        $this->merge([
            'subtotal'        => $cleanNum($this->input('subtotal')),
            'tax_amount'      => $cleanNum($this->input('tax_amount')),
            'amount_received' => $cleanNum($this->input('amount_received')),
            'auto_relock'     => $this->boolean('auto_relock', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'subtotal'        => ['required', 'integer', 'min:0'],
            'tax_amount'      => ['required', 'integer', 'min:0'],
            'amount_received' => ['required', 'integer', 'min:0'],
            'payment_method'  => ['required', 'string', 'in:cash,qris,transfer'],
            'reason'          => ['required', 'string', 'min:5', 'max:255'],
            'auto_relock'     => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan koreksi nominal wajib diisi untuk pencatatan Audit Log.',
            'reason.min'      => 'Alasan koreksi nominal minimal 5 karakter.',
        ];
    }
}
