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
    private const MANAGED_GUARDS = ['superadmin', 'kasir', 'customer'];

    public function landing(): View|RedirectResponse
    {
        $activeGuard = $this->detectAuthenticatedGuard();

        if ($activeGuard !== null) {
            return redirect()->route($this->dashboardRouteForGuard($activeGuard));
        }

        return view('welcome');
    }

    public function workshopStatus(): JsonResponse
    {
        return response()->json(MonitoringController::evaluateOperatingStatus());
    }

    public function showLoginForm(): View|RedirectResponse
    {
        $activeGuard = $this->detectAuthenticatedGuard();

        if ($activeGuard !== null) {
            return redirect()->route($this->dashboardRouteForGuard($activeGuard));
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

            $targetGuard = $this->resolveGuardFromRole((string) ($user->role ?? 'customer'));
            $remember = $request->boolean('remember');

            Auth::guard($targetGuard)->login($user, $remember);
            Auth::shouldUse($targetGuard);
            $request->session()->put('active_workshop_guard', $targetGuard);
            $request->session()->regenerate();

            return redirect()->route($this->dashboardRouteForGuard($targetGuard));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $targetGuard = strtolower(trim((string) $request->input('guard', '')));

        if (!in_array($targetGuard, [...self::MANAGED_GUARDS, 'web'], true)) {
            $refererPath = (string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH);
            if (str_starts_with($refererPath, '/superadmin')) {
                $targetGuard = 'superadmin';
            } elseif (str_starts_with($refererPath, '/kasir')) {
                $targetGuard = 'kasir';
            } elseif (str_starts_with($refererPath, '/customer')) {
                $targetGuard = 'customer';
            }
        }

        if ($targetGuard !== '' && in_array($targetGuard, [...self::MANAGED_GUARDS, 'web'], true)) {
            Auth::guard($targetGuard)->logout();
            if ($request->session()->get('active_workshop_guard') === $targetGuard) {
                $request->session()->forget('active_workshop_guard');
            }
        } else {
            foreach ([...self::MANAGED_GUARDS, 'web'] as $guardName) {
                if (Auth::guard($guardName)->check()) {
                    Auth::guard($guardName)->logout();
                }
            }
            $request->session()->forget('active_workshop_guard');
        }

        if ($this->detectAuthenticatedGuard() === null) {
            $request->session()->invalidate();
        }

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil logout.');
    }

    private function detectAuthenticatedGuard(): ?string
    {
        $preferred = (string) session('active_workshop_guard', '');
        if ($preferred !== '' && in_array($preferred, self::MANAGED_GUARDS, true) && Auth::guard($preferred)->check()) {
            return $preferred;
        }

        foreach (self::MANAGED_GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                return $guard;
            }
        }

        if (Auth::check()) {
            return $this->resolveGuardFromRole((string) (Auth::user()->role ?? 'customer'));
        }

        return null;
    }

    private function resolveGuardFromRole(string $rawRole): string
    {
        $role = trim(strtolower($rawRole));

        if (in_array($role, ['superadmin', 'super_admin', 'owner'], true)) {
            return 'superadmin';
        }

        if ($role === 'kasir') {
            return 'kasir';
        }

        return 'customer';
    }

    private function dashboardRouteForGuard(string $guard): string
    {
        return match ($guard) {
            'superadmin' => 'superadmin.dashboard',
            'kasir' => 'kasir.dashboard',
            default => 'customer.dashboard',
        };
    }
}
