<?php

namespace App\Http\Requests\SuperAdmin\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class ToggleLockTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check() || Auth::check();
    }

    public function rules(): array
    {
        $isUnlockRoute = $this->routeIs('superadmin.transaksi.unlock');

        return [
            'reason' => $isUnlockRoute
                ? ['required', 'string', 'min:5', 'max:255']
                : ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembukaan kunci (Unlock) wajib diisi untuk jejak audit forensik.',
            'reason.min'      => 'Alasan pembukaan kunci minimal 5 karakter.',
        ];
    }
}
