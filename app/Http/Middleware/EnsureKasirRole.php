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
        // Jalur 1: Operator Kasir aktif langsung melalui guard 'kasir'
        if (Auth::guard('kasir')->check()) {
            Auth::shouldUse('kasir');

            $user = Auth::guard('kasir')->user();
            $role = trim(strtolower((string) ($user->role ?? 'customer')));

            if (isset($user->is_active) && !$user->is_active) {
                Auth::guard('kasir')->logout();

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Akun Kasir Anda telah dinonaktifkan oleh Super Admin.'], 403);
                }
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Kasir Anda telah dinonaktifkan oleh Super Admin.',
                ]);
            }

            if (!in_array($role, ['kasir', 'superadmin', 'super_admin', 'owner'], true)) {
                Auth::guard('kasir')->logout();

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Akses ditolak. Khusus operator Kasir.'], 403);
                }
                return redirect()->route('login')
                    ->with('info', 'Silakan login menggunakan akun Kasir untuk mengakses halaman operasional Kasir.');
            }

            return $next($request);
        }

        // Jalur 2: SuperAdmin Supervision Bridge (akses langsung dari Central Command tanpa login ulang)
        if (Auth::guard('superadmin')->check()) {
            $saUser = Auth::guard('superadmin')->user();
            $saRole = trim(strtolower((string) ($saUser->role ?? '')));

            if ((!isset($saUser->is_active) || $saUser->is_active) && in_array($saRole, ['superadmin', 'super_admin', 'owner'], true)) {
                Auth::shouldUse('superadmin');
                $request->attributes->set('superadmin_supervision', true);

                return $next($request);
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Sesi Kasir tidak aktif.'], 401);
        }

        return redirect()->route('login');
    }
}
