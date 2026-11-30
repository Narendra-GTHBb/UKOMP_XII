<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\PendingGoogleRegistration;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\GoogleOAuthService;
use App\Services\OtpService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected GoogleOAuthService $googleOAuthService,
    ) {}

    /**
     * Minta kode OTP login via email.
     * FR-AUTH-01: Respons selalu seragam.
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $result = $this->otpService->requestOtp($validated['email']);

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

        $user = $this->otpService->verifyOtp($validated['email'], $validated['code']);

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
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.max' => 'Nama depan terlalu panjang.',
            'last_name.max' => 'Nama belakang terlalu panjang.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password terlalu panjang.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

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
            $this->otpService->requestOtp($email);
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
            $this->otpService->verifyOtp($pending->email, $validated['code'], autoCreate: false);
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

        $verificationAction = match (true) {
            $user === null => 'register',
            $user->google_id === $googleUser['google_id'] => 'login',
            default => 'link',
        };

        $verificationEmail = $user?->email ?? $googleUser['email'];
        PendingGoogleRegistration::where('expires_at', '<=', now())->delete();

        try {
            $this->otpService->requestOtp($verificationEmail);
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengirim kode OTP.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $registrationToken = bin2hex(random_bytes(32));
        $name = trim(($googleUser['first_name'] ?? '').' '.($googleUser['last_name'] ?? ''))
            ?: trim($googleUser['name'])
            ?: ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $verificationEmail)[0]));

        PendingGoogleRegistration::updateOrCreate(
            ['email' => $verificationEmail],
            [
                'google_id' => $googleUser['google_id'],
                'name' => $name,
                'avatar' => $googleUser['avatar'],
                'registration_token_hash' => hash('sha256', $registrationToken),
                'expires_at' => now()->addMinutes(10),
            ],
        );

        return response()->json([
            'success' => true,
            'message' => match ($verificationAction) {
                'register' => 'Kode OTP telah dikirim untuk menyelesaikan pendaftaran.',
                'link' => 'Kode OTP telah dikirim untuk mengonfirmasi pembaruan tautan Google.',
                default => 'Kode OTP telah dikirim untuk mengonfirmasi login Google.',
            },
            'data' => [
                'registration_required' => true,
                'verification_action' => $verificationAction,
                'email' => $verificationEmail,
                'registration_token' => $registrationToken,
            ],
        ], 202);
    }

    /**
     * Verify the email OTP and complete the pending Google authentication.
     */
    public function verifyGoogleRegistration(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registration_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $pending = PendingGoogleRegistration::where(
            'registration_token_hash',
            hash('sha256', $validated['registration_token']),
        )->where('expires_at', '>', now())->first();

        if (! $pending) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pendaftaran Google kedaluwarsa. Mulai lagi dengan Google.',
            ], 401);
        }

        $existingUser = User::where('email', $pending->email)->first();
        if ($existingUser && ($existingUser->isAdmin() || ! $existingUser->is_active)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat digunakan untuk mendaftar sebagai peserta.',
            ], 403);
        }

        $googleOwner = User::where('google_id', $pending->google_id)->first();
        if ($googleOwner && $googleOwner->email !== $pending->email) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Google ini sudah terhubung ke akun lain.',
            ], 409);
        }

        try {
            $this->otpService->verifyOtp($pending->email, $validated['code'], autoCreate: false);
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi OTP gagal.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $user = DB::transaction(function () use ($pending) {
            $user = User::where('email', $pending->email)->lockForUpdate()->first();

            if (! $user) {
                $user = User::create([
                    'name' => $pending->name,
                    'email' => $pending->email,
                    'google_id' => $pending->google_id,
                    'avatar' => $pending->avatar,
                    'password' => null,
                    'role' => 'user',
                    'is_active' => true,
                    'profile_completed_at' => null,
                    'terms_accepted_at' => null,
                ]);
            } elseif ($user->google_id !== $pending->google_id) {
                $user->update([
                    'google_id' => $pending->google_id,
                    'avatar' => $user->avatar ?? $pending->avatar,
                ]);
            }

            $pending->delete();

            return $user;
        });

        $user->tokens()->delete();
        $token = $user->createToken('android-google-token', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi Google berhasil.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ], 201);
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
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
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
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'terms_accepted' => ['accepted'],
        ], [
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.max' => 'Nama depan terlalu panjang.',
            'last_name.max' => 'Nama belakang terlalu panjang.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.min' => 'Nomor WhatsApp terlalu pendek.',
            'phone.max' => 'Nomor WhatsApp terlalu panjang.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
            'terms_accepted.accepted' => 'Anda perlu menyetujui ketentuan dan kebijakan data.',
        ]);

        $firstName = trim($validated['first_name']);
        $lastName = trim($validated['last_name'] ?? '');
        $name = trim($firstName.' '.$lastName);

        $user = $request->user();
        $user->update([
            'name' => $name,
            'phone' => trim($validated['phone']),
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
