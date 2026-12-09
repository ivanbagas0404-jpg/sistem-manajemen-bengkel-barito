<?php

namespace App\Http\Requests\SuperAdmin\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class RejectPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check() || Auth::check();
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan bukti transfer wajib diisi agar pelanggan mengetahui penyebabnya.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ];
    }
}
