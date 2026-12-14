<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PersonName;
use App\Services\GoogleOAuthService;
use App\Services\OtpService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserAuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected GoogleOAuthService $googleService
    ) {}

    /**
     * Tampilkan halaman masuk (Input Email & Password atau Google).
     * Selalu bersih dari sesi OTP lama jika dibuka kembali.
     */
    public function showLoginForm(Request $request): View
    {
        session()->forget([
            'otp_email',
            'otp_action',
            'google_auth_data',
            'pending_registration',
            'google_oauth_state',
            'google_oauth_action',
        ]);

        return view('auth.login');
    }

    /**
     * Tampilkan halaman register.
     */
    public function showRegisterForm(): View
    {
        session()->forget([
            'otp_email',
            'otp_action',
            'google_auth_data',
            'pending_registration',
            'google_oauth_state',
            'google_oauth_action',
        ]);

        return view('auth.register');
    }

    /**
     * Tampilkan halaman khusus verifikasi kode OTP 6-digit.
     */
    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $email = session('otp_email');

        if (! $email) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi verifikasi telah kedaluwarsa. Silakan masuk kembali.']);
        }

        $action = session('otp_action', 'login');

        return view('auth.otp', compact('email', 'action'));
    }

    /**
     * LOGIN DARI FIELD MANUAL:
     * HANYA BISA JIKA AKUN SUDAH TERDAFTAR.
     * Jika belum daftar -> TOLAK langsung, tidak kirim OTP.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = strtolower(trim($validated['email']));
        $throttleKey = 'user-login:'.$request->ip().'|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Silakan tunggu {$seconds} detik.",
            ]);
        }

        $user = User::where('email', $email)->first();

        // 1. SYARAT MUTLAK: AKUN HARUS SUDAH TERDAFTAR
        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Akun dengan email ini belum terdaftar. Silakan daftar akun baru terlebih dahulu.',
            ]);
        }

        // 2. Validasi password
        if ($user->password && ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }

        // 3. Cek admin atau status nonaktif
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Akun admin tidak bisa masuk di halaman ini. Gunakan Portal Admin.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // 4. Akun sah terdaftar -> Kirim kode OTP ke email tujuan
        try {
            $this->otpService->requestOtp($email);
            session([
                'otp_email' => $email,
                'otp_action' => 'login',
            ]);

            return redirect()->route('otp.verify.form')
                ->with('success', "Akun ditemukan! Kode OTP 6-digit telah dikirim ke {$email}.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * REGISTER DARI FIELD MANUAL:
     * Buat calon akun baru, lalu WAJIB kirim OTP ke email untuk verifikasi & aktivasi akun.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120', new PersonName],
            'last_name' => ['nullable', 'string', 'max:120', new PersonName],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.max' => 'Nama depan maksimal 120 karakter.',
            'last_name.max' => 'Nama belakang maksimal 120 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk melalui menu Login.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $name = trim($validated['first_name'].' '.($validated['last_name'] ?? ''));

        // Simpan draf calon user
        session([
            'pending_registration' => [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($validated['password']),
            ],
            'otp_email' => $email,
            'otp_action' => 'register',
        ]);

        // Kirim kode OTP aktivasi akun
        try {
            $this->otpService->requestOtp($email, 'register');

            return redirect()->route('otp.verify.form')
                ->with('success', "Pendaftaran diterima! Kode OTP 6-digit telah dikirim ke {$email}. Masukkan kode untuk mengaktifkan akun.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * VERIFIKASI KODE OTP:
     * - Jika Login: Login user yang sudah ada.
     * - Jika Register / Akun Baru: Buat user baru ke database, lalu login.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $email = strtolower(trim($validated['email']));
        $action = session('otp_action', 'login');

        try {
            // Verifikasi OTP
            $user = $this->otpService->verifyOtp(
                $email,
                $validated['code'],
                autoCreate: false,
                purpose: $action === 'register' ? 'register' : 'login',
            );

            if ($action === 'register' || ! $user) {
                $pending = session('pending_registration');

                if (! $user) {
                    $user = User::create([
                        'name' => $pending['name'] ?? explode('@', $email)[0],
                        'email' => $pending['email'] ?? $email,
                        'password' => $pending['password'] ?? null,
                        'google_id' => null,
                        'avatar' => null,
                        'role' => 'user',
                        'is_active' => true,
                        // Pendaftaran web sudah mengisi nama, jadi tidak perlu
                        // dipaksa melengkapi profil lagi saat masuk lewat APK.
                        'profile_completed_at' => now(),
                    ]);
                }
            }

            if (! $user) {
                return redirect()->route('login')
                    ->withErrors(['email' => 'Gagal memproses data akun. Silakan coba kembali.']);
            }

            // Bersihkan sesi OTP sebelum login & regenerate
            session()->forget(['otp_email', 'otp_action', 'pending_registration', 'google_auth_data']);
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('user.dashboard')
                ->with('success', 'Selamat datang, '.$user->name.'! Anda berhasil masuk.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Kirim ulang kode OTP.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'action' => ['nullable', 'string', 'in:login,register'],
        ]);

        $email = strtolower(trim($validated['email']));
        $sessionEmail = strtolower((string) session('otp_email'));
        $action = session('otp_action');

        // Jangan izinkan OTP dikirim hanya dengan email: itu akan melewati password.
        // Kirim ulang hanya boleh untuk sesi OTP yang sudah dimulai dari login/daftar.
        if ($sessionEmail === '' || $sessionEmail !== $email || ! in_array($action, ['login', 'register'], true)) {
            return back()->withErrors([
                'email' => 'Sesi OTP tidak ditemukan. Silakan masuk atau daftar terlebih dahulu.',
            ]);
        }

        try {
            $this->otpService->requestOtp($email, $action === 'register' ? 'register' : 'login');
            session([
                'otp_email' => $email,
                'otp_action' => $action,
            ]);

            return redirect()->route('otp.verify.form')
                ->with('success', "Kode OTP baru telah dikirimkan ke {$email}.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Tampilkan alur lupa password sesuai langkah sesi.
     */
    public function showForgotPassword(): View
    {
        $email = strtolower((string) session('password_reset_email'));
        $hasToken = (string) session('password_reset_token') !== '';

        return view('auth.forgot-password', [
            'step' => $hasToken ? 3 : ($email !== '' ? 2 : 1),
            'email' => $email,
        ]);
    }

    /**
     * Kirim OTP reset password ke email akun.
     */
    public function sendPasswordResetOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar.'])->withInput();
        }

        if ($user->isAdmin() || ! $user->is_active) {
            return back()->withErrors(['email' => 'Akun ini tidak dapat menggunakan fitur lupa password.'])->withInput();
        }

        try {
            $this->otpService->requestOtp($email, 'password_reset');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        session([
            'password_reset_email' => $email,
            'password_reset_token' => '',
        ]);

        return redirect()->route('password.forgot')
            ->with('success', "Kode OTP telah dikirim ke {$email}.");
    }

    /**
     * Verifikasi OTP reset dan buat token untuk langkah password baru.
     */
    public function verifyPasswordResetOtp(Request $request): RedirectResponse
    {
        $email = strtolower((string) session('password_reset_email'));
        if ($email === '') {
            return redirect()->route('password.forgot')
                ->withErrors(['email' => 'Mulai lagi dengan memasukkan email akun.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        try {
            $this->otpService->verifyOtp($email, $validated['code'], autoCreate: false, purpose: 'password_reset');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $resetToken = bin2hex(random_bytes(32));
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($resetToken), 'created_at' => now()],
        );
        session(['password_reset_token' => $resetToken]);

        return redirect()->route('password.forgot')
            ->with('success', 'Kode OTP benar. Silakan buat password baru.');
    }

    /**
     * Simpan password baru dan langsung masuk ke portal pengguna.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $email = strtolower((string) session('password_reset_email'));
        $resetToken = (string) session('password_reset_token');

        if ($email === '' || $resetToken === '') {
            return redirect()->route('password.forgot')
                ->withErrors(['email' => 'Sesi reset password sudah tidak berlaku. Minta kode OTP baru.']);
        }

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (
            ! $record
            || ! Hash::check($resetToken, $record->token)
            || Carbon::parse($record->created_at)->addMinutes(10)->isPast()
        ) {
            session()->forget(['password_reset_email', 'password_reset_token']);

            return redirect()->route('password.forgot')
                ->withErrors(['email' => 'Sesi reset password sudah tidak berlaku. Minta kode OTP baru.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user || $user->isAdmin() || ! $user->is_active) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun ini tidak dapat menggunakan fitur lupa password.']);
        }

        $user->update(['password' => $validated['password']]);
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        session()->forget(['password_reset_email', 'password_reset_token']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')
            ->with('success', 'Password berhasil dibuat. Selamat datang kembali, '.$user->name.'!');
    }

    /**
     * Reset / batal verifikasi.
     */
    public function resetEmail(): RedirectResponse
    {
        $action = session('otp_action', 'login');
        session()->forget(['otp_email', 'otp_action', 'pending_registration', 'google_auth_data']);

        return $action === 'register' ? redirect()->route('register') : redirect()->route('login');
    }

    /**
     * Redirect Google OAuth.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $action = $request->query('action', 'login');
        if (! in_array($action, ['login', 'register'], true)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Jenis autentikasi Google tidak valid.']);
        }

        if (! $this->googleService->isWebConfigured()) {
            $route = $action === 'register' ? 'register' : 'login';

            return redirect()->route($route)
                ->withErrors(['email' => 'Login Google belum dikonfigurasi. Gunakan email dan OTP sementara.']);
        }

        $state = Str::random(40);
        session([
            'google_oauth_state' => $state,
            'google_oauth_action' => $action,
        ]);

        return redirect()->away($this->googleService->getRedirectUrl($state));
    }

    /**
     * Callback Google OAuth resmi.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            session()->forget(['google_oauth_state', 'google_oauth_action']);

            return redirect()->route('login')
                ->with('status', 'Login Google dibatalkan.');
        }

        $expectedState = session()->pull('google_oauth_state');
        $action = session()->pull('google_oauth_action', 'login');
        $receivedState = $request->query('state');

        if (
            ! is_string($expectedState)
            || ! is_string($receivedState)
            || ! hash_equals($expectedState, $receivedState)
        ) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi Google tidak valid atau telah kedaluwarsa. Coba lagi.']);
        }

        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Gagal mendapatkan otorisasi dari Google.']);
        }

        try {
            $googleUser = $this->googleService->handleCallback($code);
        } catch (ConnectionException) {
            return redirect()->route($action === 'register' ? 'register' : 'login')
                ->withErrors(['email' => 'Layanan Google sedang tidak dapat dijangkau. Coba lagi.']);
        }

        if (! $googleUser || ! $googleUser['email']) {
            return redirect()->route($action === 'register' ? 'register' : 'login')
                ->withErrors(['email' => 'Gagal mengambil data profil dari Google.']);
        }

        $email = strtolower(trim($googleUser['email']));
        $user = User::where('google_id', $googleUser['google_id'])->first()
            ?? User::where('email', $email)->first();

        if ($action === 'register') {
            if ($user) {
                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Google ini sudah terdaftar. Silakan masuk.']);
            }

            $user = User::create([
                'name' => trim(($googleUser['first_name'] ?? '').' '.($googleUser['last_name'] ?? '')) ?: ($googleUser['name'] ?: explode('@', $email)[0]),
                'email' => $email,
                'password' => null,
                'google_id' => $googleUser['google_id'],
                'avatar' => $googleUser['avatar'],
                'role' => 'user',
                'is_active' => true,
                'profile_completed_at' => now(),
            ]);

            session()->forget(['otp_email', 'otp_action', 'pending_registration', 'google_auth_data']);
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('user.dashboard')
                ->with('success', 'Pendaftaran dengan Google berhasil. Selamat datang, '.$user->name.'!');
        }

        if (! $user) {
            return redirect()->route('register')
                ->withErrors(['email' => "Akun Google [{$email}] belum terdaftar. Silakan daftar dengan Google terlebih dahulu."]);
        }

        if ($user->isAdmin() || ! $user->is_active) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun ini tidak dapat digunakan untuk masuk sebagai peserta.']);
        }

        if ($user->google_id && $user->google_id !== $googleUser['google_id']) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email ini sudah terhubung ke akun Google lain.']);
        }

        $user->update([
            'google_id' => $googleUser['google_id'],
            'avatar' => $user->avatar ?? $googleUser['avatar'],
        ]);

        session()->forget(['otp_email', 'otp_action', 'pending_registration', 'google_auth_data']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')
            ->with('success', 'Login dengan Google berhasil. Selamat datang, '.$user->name.'!');
    }

    /**
     * Logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->boolean('switch_to_user')) {
            return redirect()->route('login')
                ->with('success', 'Anda telah keluar dari akun admin. Silakan masuk sebagai pengguna.');
        }

        if ($request->boolean('switch_to_admin')) {
            return redirect()->route('admin.login')
                ->with('success', 'Anda telah keluar dari akun pengguna. Silakan masuk sebagai admin.');
        }

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar.');
    }
}
