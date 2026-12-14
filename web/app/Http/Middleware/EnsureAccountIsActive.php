<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak akses dari akun yang sudah dinonaktifkan admin.
 *
 * Tanpa middleware ini, menonaktifkan pengguna (is_active = false) tidak
 * mencabut token API maupun session web yang sudah terlanjur dibuat.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->is_active) {
            return $next($request);
        }

        // Cabut semua token milik akun tersebut agar tidak bisa dipakai lagi.
        $user->tokens()->delete();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sudah dinonaktifkan. Hubungi admin Tripwise.',
            ], 403);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Akun Anda sudah dinonaktifkan. Hubungi admin Tripwise.']);
    }
}
