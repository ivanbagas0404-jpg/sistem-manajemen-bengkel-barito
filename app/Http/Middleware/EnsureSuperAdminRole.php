<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('superadmin')->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Sesi Super Admin tidak aktif.'], 401);
            }
            return redirect()->route('login')->withErrors([
                'email' => 'Silakan login menggunakan akun Super Admin / Owner terlebih dahulu.',
            ]);
        }

        Auth::shouldUse('superadmin');

        $user = Auth::guard('superadmin')->user();
        $role = strtolower(trim((string) ($user->role ?? '')));

        if (isset($user->is_active) && !$user->is_active) {
            Auth::guard('superadmin')->logout();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Akun Super Admin ini sedang dinonaktifkan.'], 403);
            }
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi pemilik bengkel.',
            ]);
        }

        if (!in_array($role, ['superadmin', 'super_admin', 'owner'], true)) {
            Auth::guard('superadmin')->logout();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Akses ditolak. Khusus Super Admin / Owner.'], 403);
            }
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda tidak memiliki hak akses ke panel Super Admin.',
            ]);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
