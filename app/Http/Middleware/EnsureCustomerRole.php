<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('customer')->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Sesi Pelanggan tidak aktif.'], 401);
            }
            return redirect()->route('login');
        }

        Auth::shouldUse('customer');

        $user = Auth::guard('customer')->user();

        if (isset($user->is_active) && !$user->is_active) {
            Auth::guard('customer')->logout();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Akun Pelanggan Anda sedang dinonaktifkan.'], 403);
            }
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin Auto Barito Garage.',
            ]);
        }

        $role = strtolower(trim((string) ($user->role ?: 'customer')));

        if (in_array($role, ['superadmin', 'super_admin', 'owner', 'kasir'], true)) {
            Auth::guard('customer')->logout();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Akses ditolak. Khusus akun Pelanggan.'], 403);
            }
            return redirect()->route('login')
                ->with('info', 'Silakan login menggunakan akun Pelanggan untuk mengakses Portal Pelanggan.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
