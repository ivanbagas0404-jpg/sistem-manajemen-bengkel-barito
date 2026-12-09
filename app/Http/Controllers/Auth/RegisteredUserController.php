<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'min:2', 'max:100'],
            'phone'    => ['required', 'string', 'min:8', 'max:25'],
            'email'    => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required'     => 'Nama pembalap / pelanggan wajib diisi.',
            'phone.required'    => 'Nomor telepon / WhatsApp wajib diisi.',
            'email.required'    => 'Alamat email wajib diisi.',
            'email.email'       => 'Format alamat email tidak valid.',
            'email.unique'      => 'Alamat email ini sudah terdaftar. Silakan login.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min'      => 'Kata sandi minimal 6 karakter.',
        ]);

        // Bersihkan hanya guard customer sebelumnya tanpa mematikan sesi SuperAdmin/Kasir di tab lain
        if (Auth::guard('customer')->check()) {
            Auth::guard('customer')->logout();
        }

        $payload = [
            'name'     => trim($validated['name']),
            'email'    => strtolower(trim($validated['email'])),
            'password' => $validated['password'], // Otomatis ter-hash oleh cast 'password' => 'hashed' di User.php
        ];

        if (Schema::hasColumn('users', 'phone')) {
            $payload['phone'] = preg_replace('/[^0-9+]/', '', $validated['phone']);
        }

        if (Schema::hasColumn('users', 'role')) {
            $payload['role'] = 'customer';
        }

        $user = User::create($payload);

        Auth::guard('customer')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('customer.dashboard')
            ->with('success', 'Selamat datang di Auto Barito Garage, ' . $user->name . '! Profil Anda berhasil dibuat.');
    }
}
