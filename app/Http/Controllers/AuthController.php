<?php

namespace App\Http\Controllers;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function landing(): RedirectResponse
    {
        if (Auth::guard('superadmin')->check()) {
            return redirect()->route('superadmin.dashboard');
        }

        if (Auth::guard('kasir')->check()) {
            return redirect()->route('kasir.dashboard');
        }

        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.dashboard');
        }

        if (Auth::check()) {
            $role = trim(strtolower((string) (Auth::user()->role ?? 'customer')));

            if (in_array($role, ['superadmin', 'super_admin', 'owner'], true)) {
                return redirect()->route('superadmin.dashboard');
            }

            return $role === 'kasir'
                ? redirect()->route('kasir.dashboard')
                : redirect()->route('customer.dashboard');
        }

        return redirect()->route('login');
    }

    public function workshopStatus(): JsonResponse
    {
        return response()->json(MonitoringController::evaluateOperatingStatus());
    }

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('superadmin')->check()) {
            return redirect()->route('superadmin.dashboard');
        }

        if (Auth::guard('kasir')->check()) {
            return redirect()->route('kasir.dashboard');
        }

        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $provider = Auth::createUserProvider('users');
        $user = $provider ? $provider->retrieveByCredentials($credentials) : null;

        if ($user && $provider->validateCredentials($user, $credentials)) {
            if (Schema::hasColumn('users', 'is_active') && isset($user->is_active) && !$user->is_active) {
                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan oleh SuperAdmin. Hubungi pengelola bengkel.',
                ])->onlyInput('email');
            }

            $role = trim(strtolower((string) ($user->role ?? 'customer')));
            $remember = $request->boolean('remember');

            if (in_array($role, ['superadmin', 'super_admin', 'owner'], true)) {
                Auth::guard('superadmin')->login($user, $remember);
                Auth::shouldUse('superadmin');
                $request->session()->regenerate();
                return redirect()->route('superadmin.dashboard');
            }

            if ($role === 'kasir') {
                Auth::guard('kasir')->login($user, $remember);
                Auth::shouldUse('kasir');
                $request->session()->regenerate();
                return redirect()->route('kasir.dashboard');
            }

            Auth::guard('customer')->login($user, $remember);
            Auth::shouldUse('customer');
            $request->session()->regenerate();
            return redirect()->route('customer.dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $targetGuard = strtolower((string) $request->input('guard', ''));

        if (!in_array($targetGuard, ['superadmin', 'kasir', 'customer', 'web'], true)) {
            $refererPath = (string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH);
            if (str_starts_with($refererPath, '/superadmin')) {
                $targetGuard = 'superadmin';
            } elseif (str_starts_with($refererPath, '/kasir')) {
                $targetGuard = 'kasir';
            } elseif (str_starts_with($refererPath, '/customer')) {
                $targetGuard = 'customer';
            }
        }

        if ($targetGuard !== '' && in_array($targetGuard, ['superadmin', 'kasir', 'customer', 'web'], true)) {
            Auth::guard($targetGuard)->logout();
        } else {
            foreach (['superadmin', 'kasir', 'customer', 'web'] as $guardName) {
                if (Auth::guard($guardName)->check()) {
                    Auth::guard($guardName)->logout();
                }
            }
        }

        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Anda berhasil logout.');
    }
}
