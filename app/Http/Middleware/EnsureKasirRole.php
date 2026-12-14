<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureKasirRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $hasValidKasir = false;

        if (Auth::guard('kasir')->check()) {
            $user = Auth::guard('kasir')->user();
            $role = strtolower(trim((string) ($user->role ?? 'customer')));
            $isActive = !isset($user->is_active) || (bool) $user->is_active;

            if ($isActive && in_array($role, ['kasir', 'superadmin', 'super_admin', 'owner'], true)) {
                Auth::shouldUse('kasir');
                $hasValidKasir = true;
            } else {
                Auth::guard('kasir')->logout();
            }
        }

        if ($hasValidKasir) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');

            return $response;
        }

        if (Auth::guard('superadmin')->check()) {
            $saUser = Auth::guard('superadmin')->user();
            $saRole = strtolower(trim((string) ($saUser->role ?? '')));
            $saActive = !isset($saUser->is_active) || (bool) $saUser->is_active;

            if ($saActive && in_array($saRole, ['superadmin', 'super_admin', 'owner'], true)) {
                Auth::shouldUse('superadmin');
                $request->attributes->set('superadmin_supervision', true);

                $response = $next($request);
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $response->headers->set('Pragma', 'no-cache');

                return $response;
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Sesi Kasir tidak aktif.'], 401);
        }

        return redirect()->route('login')
            ->with('info', 'Silakan login menggunakan akun Kasir untuk mengakses halaman operasional Kasir.');
    }
}
