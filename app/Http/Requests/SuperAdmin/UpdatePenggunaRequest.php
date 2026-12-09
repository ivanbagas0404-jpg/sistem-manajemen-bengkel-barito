<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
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
            'role'      => strtolower(trim((string) $this->input('role'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $routeUser = $this->route('user');
        $userId = is_object($routeUser) ? $routeUser->id : (int) $routeUser;

        return [
            'name'      => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'phone'     => ['nullable', 'string', 'max:25'],
            'role'      => ['required', 'in:superadmin,kasir,customer'],
            'is_active' => ['boolean'],
            'reason'    => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique'   => 'Email tersebut sudah digunakan oleh pengguna lain.',
            'role.in'        => 'Peran otoritas tidak valid.',
        ];
    }
}
