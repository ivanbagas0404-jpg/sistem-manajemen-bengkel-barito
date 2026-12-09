<?php

namespace App\Http\Requests\SuperAdmin\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check() || Auth::check();
    }

    public function rules(): array
    {
        return [
            'verification_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
