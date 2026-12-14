<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected TurnstileService $turnstileService,
        protected ActivityLogService $activityLog,
    ) {}

    /**
     * Tampilkan halaman login khusus admin.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Proses login email + password untuk admin dengan rate limiter.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'turnstile_token' => ['nullable', 'string', 'max:2048'],
        ]);

        if (! $this->turnstileService->verify($validated['turnstile_token'] ?? null, $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile_token' => 'Verifikasi keamanan gagal. Silakan ulangi CAPTCHA.',
            ]);
        }

        $throttleKey = 'admin-login:'.$request->ip().'|'.strtolower($validated['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Silakan tunggu {$seconds} detik.",
            ]);
        }

        if (Auth::attempt(['email' => $validated['email'], 'password' => $validated['password'], 'role' => 'admin', 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $this->activityLog->record(
                'admin.login',
                Auth::user()->name.' masuk ke panel admin dari IP '.$request->ip().'.'
            );

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages([
            'email' => 'Kombinasi email dan kata sandi admin tidak cocok atau akun tidak aktif.',
        ]);
    }

    /**
     * Logout admin.
     */
    public function logout(Request $request): RedirectResponse
    {
        // Catat sebelum sesi dihapus agar pelaku masih terbaca.
        $admin = Auth::user();
        if ($admin) {
            $this->activityLog->record('admin.logout', $admin->name.' keluar dari panel admin.', actorId: $admin->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar dari panel admin.');
    }
}
