<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StorePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'      => trim((string) $this->input('name')),
            'email'     => strtolower(trim((string) $this->input('email'))),
            'phone'     => preg_replace('/[^0-9+]/', '', (string) $this->input('phone')),
            'role'      => strtolower(trim((string) $this->input('role', 'customer'))),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:25'],
            'role'      => ['required', 'in:superadmin,kasir,customer'],
            'password'  => ['required', 'string', 'min:6', 'confirmed'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama lengkap pengguna wajib diisi.',
            'email.required'     => 'Alamat email wajib diisi.',
            'email.email'        => 'Format alamat email tidak valid.',
            'email.unique'       => 'Email tersebut sudah terdaftar pada akun lain.',
            'role.in'            => 'Peran pengguna harus Super Admin, Kasir, atau Pelanggan.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.min'       => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
