<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\PendingGoogleRegistration;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Rules\IndonesianPhoneNumber;
use App\Rules\PersonName;
use App\Services\GoogleOAuthService;
use App\Services\OtpService;
use App\Services\TurnstileService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected GoogleOAuthService $googleOAuthService,
        protected TurnstileService $turnstileService,
    ) {}

    /**
     * Login APK: verifikasi email + password sebelum mengirim OTP.
     * OTP saja tidak cukup, sehingga password tidak bisa dilewati.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'turnstile_token' => ['nullable', 'string', 'max:2048'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! $this->turnstileService->verify($validated['turnstile_token'] ?? null, $request->ip())) {
            return $this->loginError('turnstile_token', 'Verifikasi keamanan gagal. Silakan ulangi CAPTCHA.');
        }

        $email = strtolower(trim($validated['email']));
        $throttleKey = 'api-login-account:'.$request->ip().'|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan masuk. Silakan tunggu {$seconds} detik.",
                'errors' => ['email' => ["Terlalu banyak percobaan masuk. Silakan tunggu {$seconds} detik."]],
            ], 429);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            return $this->loginError('email', 'Akun dengan email ini belum terdaftar. Silakan daftar terlebih dahulu.');
        }

        if ($user->isAdmin()) {
            return $this->loginError('email', 'Akun admin tidak bisa masuk di aplikasi pengguna.');
        }

        if (! $user->is_active) {
            return $this->loginError('email', 'Akun Anda telah dinonaktifkan. Hubungi admin.');
        }

        if (! $user->password) {
            return $this->loginError('password', 'Akun ini belum memiliki password. Masuk dengan Google atau atur password lewat OTP email.');
        }

        if (! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return $this->loginError('password', 'Password yang Anda masukkan salah.');
        }

        RateLimiter::clear($throttleKey);

        try {
            $result = $this->otpService->requestOtp($email);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'email' => $email,
                'verification_action' => 'login',
            ],
        ], 202);
    }

    private function loginError(string $field, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => [$field => [$message]],
        ], 422);
    }

    /**
     * Kirim ulang OTP: untuk pendaftaran tertunda (token) atau login
     * yang sudah melewati verifikasi password.
     */
    public function resendRegistrationOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registration_token' => ['nullable', 'string', 'size:64', 'required_without:email'],
            'email' => ['nullable', 'email', 'required_without:registration_token'],
            'password' => ['nullable', 'string', 'max:255'],
        ], [
            'registration_token.size' => 'Token pendaftaran tidak valid.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $purpose = 'login';

        if (! empty($validated['registration_token'])) {
            $tokenHash = hash('sha256', $validated['registration_token']);

            $pending = PendingRegistration::where('registration_token_hash', $tokenHash)
                ->where('expires_at', '>', now())
                ->first()
                ?? PendingGoogleRegistration::where('registration_token_hash', $tokenHash)
                    ->where('expires_at', '>', now())
                    ->first();

            if (! $pending) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi pendaftaran sudah tidak berlaku. Silakan daftar ulang.',
                    'errors' => ['registration_token' => ['Sesi pendaftaran sudah tidak berlaku.']],
                ], 422);
            }

            $email = $pending->email;
            $purpose = 'register';
        } else {
            $email = strtolower(trim((string) $validated['email']));
            $user = User::where('email', $email)->first();

            if (! $user || ! $user->password || ! Hash::check((string) $validated['password'], $user->password)) {
                return $this->loginError('password', 'Email atau password tidak cocok.');
            }

            if ($user->isAdmin() || ! $user->is_active) {
                return $this->loginError('email', 'Akun ini tidak bisa masuk di aplikasi pengguna.');
            }
        }

        $result = $this->otpService->requestOtp($email, $purpose);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    /**
     * Verifikasi kode OTP dan kembalikan token Sanctum.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->otpService->verifyOtp($validated['email'], $validated['code'], autoCreate: false);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak valid atau akun tidak ditemukan.',
                'errors' => ['code' => ['Kode OTP tidak valid atau akun tidak ditemukan.']],
            ], 422);
        }

        // Cabut token lama jika ada
        $user->tokens()->delete();
        $token = $user->createToken('android-token', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Mulai pendaftaran manual dengan email + password.
     * Akun baru dibuat setelah kode OTP diverifikasi.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120', new PersonName],
            'last_name' => ['nullable', 'string', 'max:120', new PersonName],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
            'turnstile_token' => ['nullable', 'string', 'max:2048'],
        ], [
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.max' => 'Nama depan terlalu panjang.',
            'last_name.max' => 'Nama belakang terlalu panjang.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password terlalu panjang.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if (! $this->turnstileService->verify($validated['turnstile_token'] ?? null, $request->ip())) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi keamanan gagal. Silakan ulangi CAPTCHA.',
                'errors' => ['turnstile_token' => ['Verifikasi keamanan gagal. Silakan ulangi CAPTCHA.']],
            ], 422);
        }

        $email = strtolower(trim($validated['email']));

        if (User::where('email', $email)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Email sudah terdaftar. Silakan masuk dengan OTP.',
                'errors' => [
                    'email' => ['Email sudah terdaftar. Silakan masuk dengan OTP.'],
                ],
            ], 422);
        }

        $firstName = trim($validated['first_name']);
        $lastName = trim($validated['last_name'] ?? '');
        $name = trim($firstName.' '.$lastName);

        try {
            $this->otpService->requestOtp($email, 'register');
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengirim kode OTP.',
                'errors' => $exception->errors(),
            ], 422);
        }

        PendingRegistration::where('expires_at', '<=', now())->delete();

        $registrationToken = bin2hex(random_bytes(32));

        PendingRegistration::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password_hash' => Hash::make($validated['password']),
                'registration_token_hash' => hash('sha256', $registrationToken),
                'expires_at' => now()->addMinutes(10),
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP telah dikirim untuk menyelesaikan pendaftaran.',
            'data' => [
                'registration_required' => true,
                'email' => $email,
                'registration_token' => $registrationToken,
            ],
        ], 202);
    }

    /**
     * Verifikasi OTP pendaftaran manual lalu buat akun peserta.
     */
    public function verifyRegistration(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registration_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $pending = PendingRegistration::where(
            'registration_token_hash',
            hash('sha256', $validated['registration_token']),
        )->where('expires_at', '>', now())->first();

        if (! $pending) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pendaftaran kedaluwarsa. Silakan daftar ulang.',
            ], 401);
        }

        if (User::where('email', $pending->email)->exists()) {
            $pending->delete();

            return response()->json([
                'success' => false,
                'message' => 'Email sudah terdaftar. Silakan masuk dengan OTP.',
                'errors' => [
                    'email' => ['Email sudah terdaftar. Silakan masuk dengan OTP.'],
                ],
            ], 422);
        }

        try {
            $this->otpService->verifyOtp($pending->email, $validated['code'], autoCreate: false, purpose: 'register');
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi OTP gagal.',
                'errors' => $exception->errors(),
            ], 422);
        }

        try {
            $user = DB::transaction(function () use ($pending) {
                $existing = User::where('email', $pending->email)->lockForUpdate()->first();

                if ($existing) {
                    throw ValidationException::withMessages([
                        'email' => 'Email sudah terdaftar. Silakan masuk dengan OTP.',
                    ]);
                }

                $user = User::create([
                    'name' => $pending->name,
                    'email' => $pending->email,
                    'password' => $pending->password_hash,
                    'role' => 'user',
                    'is_active' => true,
                    'profile_completed_at' => null,
                    'terms_accepted_at' => null,
                ]);

                $pending->delete();

                return $user;
            });
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Pendaftaran tidak dapat diselesaikan.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $user->tokens()->delete();
        $token = $user->createToken('android-register-token', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil. Lengkapi profil Anda untuk mulai menjelajah.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Verify a Google ID token and issue an Android Sanctum token.
     */
    public function google(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
        ]);

        if (! $this->googleOAuthService->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Login Google belum dikonfigurasi di server.',
            ], 503);
        }

        try {
            $googleUser = $this->googleOAuthService->verifyIdToken($validated['id_token']);
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan verifikasi Google sedang tidak dapat dijangkau.',
            ], 503);
        }

        if ($googleUser === null) {
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $userByGoogleId = User::where('google_id', $googleUser['google_id'])->first();
        $userByEmail = User::where('email', $googleUser['email'])->first();

        if ($userByGoogleId && $userByEmail && $userByGoogleId->id !== $userByEmail->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Google dan email terhubung ke akun peserta yang berbeda.',
            ], 409);
        }

        $user = $userByGoogleId ?? $userByEmail;

        if ($user && ($user->isAdmin() || ! $user->is_active)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat digunakan untuk masuk ke aplikasi peserta.',
            ], 403);
        }

        if ($user && $user->google_id && $user->google_id !== $googleUser['google_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Email ini sudah terhubung ke akun Google lain.',
            ], 409);
        }

        $isNewUser = $user === null;
        $name = trim(($googleUser['first_name'] ?? '').' '.($googleUser['last_name'] ?? ''))
            ?: trim($googleUser['name'])
            ?: ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $googleUser['email'])[0]));

        $user = DB::transaction(function () use ($googleUser, $name) {
            $user = User::where('email', $googleUser['email'])->lockForUpdate()->first();

            if (! $user) {
                return User::create([
                    'name' => $name,
                    'email' => $googleUser['email'],
                    'google_id' => $googleUser['google_id'],
                    'avatar' => $googleUser['avatar'],
                    'password' => null,
                    'role' => 'user',
                    'is_active' => true,
                    'profile_completed_at' => null,
                    'terms_accepted_at' => null,
                ]);
            }

            $user->update([
                'google_id' => $googleUser['google_id'],
                'avatar' => $user->avatar ?? $googleUser['avatar'],
            ]);

            return $user;
        });

        $user->tokens()->delete();
        $token = $user->createToken('android-google-token', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $isNewUser
                ? 'Pendaftaran dengan Google berhasil. Lengkapi profil untuk mulai menjelajah.'
                : 'Login dengan Google berhasil.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ], $isNewUser ? 201 : 200);
    }

    /**
     * Ambil data profil user saat ini.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data user berhasil diambil.',
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * Perbarui data profil user (nama dan nomor HP).
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', new PersonName],
            'phone' => ['nullable', 'string', 'max:20', new IndonesianPhoneNumber],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'phone' => array_key_exists('phone', $validated)
                ? IndonesianPhoneNumber::normalize($validated['phone'])
                : $user->phone,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Lengkapi profil peserta baru dari APK (nama, WhatsApp, persetujuan).
     */
    public function completeProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120', new PersonName],
            'last_name' => ['nullable', 'string', 'max:120', new PersonName],
            'phone' => ['required', 'string', 'max:20', new IndonesianPhoneNumber],
            'terms_accepted' => ['accepted'],
        ], [
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.max' => 'Nama depan terlalu panjang.',
            'last_name.max' => 'Nama belakang terlalu panjang.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.max' => 'Nomor WhatsApp terlalu panjang.',
            'terms_accepted.accepted' => 'Anda perlu menyetujui ketentuan dan kebijakan data.',
        ]);

        $firstName = trim($validated['first_name']);
        $lastName = trim($validated['last_name'] ?? '');
        $name = trim($firstName.' '.$lastName);

        $user = $request->user();
        $user->update([
            'name' => $name,
            'phone' => IndonesianPhoneNumber::normalize($validated['phone']),
            'profile_completed_at' => $user->profile_completed_at ?? now(),
            'terms_accepted_at' => $user->terms_accepted_at ?? now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil dilengkapi. Selamat menjelajah!',
            'data' => new UserResource($user->fresh()),
        ]);
    }

    /**
     * Lupa password: kirim OTP reset ke email akun.
     */
    public function forgotPassword(Request $request): JsonResponse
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
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar.',
                'errors' => ['email' => ['Email tidak terdaftar.']],
            ], 422);
        }

        if ($user->isAdmin() || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat menggunakan fitur lupa password.',
            ], 403);
        }

        try {
            $result = $this->otpService->requestOtp($email, 'password_reset');
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => ['email' => $email],
        ]);
    }

    /**
     * Verifikasi OTP reset dan keluarkan token sekali pakai untuk membuat password baru.
     */
    public function verifyPasswordResetOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user || $user->isAdmin() || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat menggunakan fitur lupa password.',
            ], 403);
        }

        try {
            $this->otpService->verifyOtp($email, $validated['code'], autoCreate: false, purpose: 'password_reset');
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        $resetToken = bin2hex(random_bytes(32));

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($resetToken),
                'created_at' => now(),
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP benar. Silakan buat password baru.',
            'data' => [
                'email' => $email,
                'reset_token' => $resetToken,
            ],
        ]);
    }

    /**
     * Simpan password baru setelah OTP reset diverifikasi, lalu langsung login.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reset_token' => ['required', 'string', 'size:64'],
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

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (
            ! $record
            || ! Hash::check($validated['reset_token'], $record->token)
            || Carbon::parse($record->created_at)->addMinutes(10)->isPast()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset password sudah tidak berlaku. Minta kode OTP baru.',
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (! $user || $user->isAdmin() || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat menggunakan fitur lupa password.',
            ], 403);
        }

        $user->update(['password' => $validated['password']]);
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        $token = $user->createToken('android-password-reset', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil dibuat. Anda sudah masuk ke aplikasi.',
            'data' => [
                'user' => new UserResource($user->fresh()),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Kirim OTP ke email akun untuk mengatur atau mengganti password.
     */
    public function requestPasswordOtp(Request $request): JsonResponse
    {
        $result = $this->otpService->requestOtp($request->user()->email);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    /**
     * Verifikasi OTP email sebelum membuat atau mengganti password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
        ]);

        $user = $request->user();
        $verifiedUser = $this->otpService->verifyOtp(
            $user->email,
            $validated['code'],
            autoCreate: false,
        );

        if (! $verifiedUser || $verifiedUser->id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi email tidak cocok dengan akun yang sedang digunakan.',
            ], 403);
        }

        $user->update(['password' => $validated['password']]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    /**
     * Logout dan cabut token Sanctum saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
