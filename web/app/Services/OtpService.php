<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OtpService
{
    /**
     * Kirim permintaan kode OTP.
     * Mengembalikan respons seragam, terlepas dari apakah email valid, terdaftar, nonaktif, atau admin.
     */
    public function requestOtp(string $email, string $purpose = 'login'): array
    {
        $normalizedEmail = strtolower(trim($email));

        // Rate limit: cek apakah ada permintaan dalam 15 detik terakhir (agar responsif saat demo)
        $recentOtp = OtpCode::where('email', $normalizedEmail)
            ->where('created_at', '>=', now()->subSeconds(15))
            ->first();

        if ($recentOtp) {
            throw ValidationException::withMessages([
                'email' => 'Silakan tunggu 15 detik sebelum meminta kode OTP kembali.',
            ]);
        }

        // Rate limit: maksimal 20 permintaan per jam (fleksibel untuk demo pengujian)
        $hourlyCount = OtpCode::where('email', $normalizedEmail)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourlyCount >= 20) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak permintaan OTP. Silakan coba lagi nanti.',
            ]);
        }

        // Cek jika akun berrole admin atau dinonaktifkan: abaikan pengiriman senyap (silent drop)
        $existingUser = User::where('email', $normalizedEmail)->first();
        if ($existingUser && ($existingUser->isAdmin() || ! $existingUser->is_active)) {
            return [
                'message' => 'Jika email valid, kode OTP telah dikirimkan ke email Anda.',
            ];
        }

        // Buat kode 6 digit
        $plainCode = (string) random_int(100000, 999999);

        $otp = OtpCode::create([
            'email' => $normalizedEmail,
            'purpose' => $purpose,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        // Jangan pernah mencatat kode OTP plaintext (atau potongannya) ke log.
        // Kode hanya dikirim melalui email tujuan.

        // Kirim email via Mail (format HTML responsif untuk Gmail)
        try {
            $htmlContent = "
            <div style='font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 16px; background-color: #ffffff;'>
                <div style='text-align: center; margin-bottom: 24px;'>
                    <h2 style='color: #005da6; margin: 0; font-size: 24px;'>Tripwise</h2>
                    <p style='color: #64748b; font-size: 13px; margin: 4px 0 0 0;'>Verifikasi Akses Pengguna</p>
                </div>
                <div style='background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center;'>
                    <p style='margin: 0 0 12px 0; font-size: 13px; color: #475569;'>Berikut adalah kode OTP 6 digit untuk memverifikasi akses ke akun Tripwise:</p>
                    <div style='font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #005da6; font-family: monospace; padding: 8px 0;'>{$plainCode}</div>
                    <p style='margin: 12px 0 0 0; font-size: 11px; color: #94a3b8;'>Kode ini kedaluwarsa dalam 10 menit. Jangan berikan kode ini kepada siapa pun.</p>
                </div>
                <div style='text-align: center; margin-top: 20px; font-size: 11px; color: #94a3b8;'>
                    &copy; ".date('Y').' Tripwise. UKK RPL.
                </div>
            </div>';

            // Jangan pernah mengaku "terkirim" jika mailer masih mode log.
            // Kejadian ini membuat OTP hanya masuk file log dan tidak sampai ke email.
            if (config('mail.default') === 'log') {
                $otp->delete();

                throw ValidationException::withMessages([
                    'email' => 'Pengiriman email belum dikonfigurasi (mailer masih mode log). Periksa MAIL_MAILER di .env lalu jalankan ulang server.',
                ]);
            }

            $subject = match ($purpose) {
                'register' => 'Kode OTP Pendaftaran Tripwise',
                'password_reset' => 'Kode OTP Reset Password Tripwise',
                default => 'Kode OTP Masuk Tripwise',
            };

            Mail::html($htmlContent, function ($message) use ($normalizedEmail, $subject) {
                $message->to($normalizedEmail)
                    ->subject($subject);
            });
        } catch (\Throwable $e) {
            report($e);
            $otp->delete();

            throw ValidationException::withMessages([
                'email' => 'Kode OTP gagal dikirim. Periksa koneksi email server lalu coba lagi.',
            ]);
        }

        return [
            'message' => 'Jika email valid, kode OTP telah dikirimkan ke email Anda.',
        ];
    }

    /**
     * Verifikasi kode OTP dan kembalikan User (atau null jika autoCreate false dan user belum terdaftar).
     */
    public function verifyOtp(
        string $email,
        string $code,
        bool $autoCreate = true,
        string $purpose = 'login',
    ): ?User {
        $normalizedEmail = strtolower(trim($email));

        // Cari OTP terbaru yang belum kedaluwarsa & belum digunakan
        $otp = OtpCode::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        if ($otp->attempts >= 5) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP telah melebihi batas percobaan. Silakan minta kode baru.',
            ]);
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages([
                'code' => 'Kode OTP yang Anda masukkan salah.',
            ]);
        }

        // Sukses: tandai used
        $otp->update(['used_at' => now()]);

        // Cek jika akun admin / nonaktif: tolak login
        $existingUser = User::where('email', $normalizedEmail)->first();
        if ($existingUser && ($existingUser->isAdmin() || ! $existingUser->is_active)) {
            throw ValidationException::withMessages([
                'email' => 'Akun tidak diizinkan masuk melalui metode ini.',
            ]);
        }

        if (! $existingUser && $autoCreate) {
            // Generate nama awal dari bagian sebelum @
            $defaultName = explode('@', $normalizedEmail)[0];
            $defaultName = ucwords(str_replace(['.', '_', '-'], ' ', $defaultName));

            $existingUser = User::create([
                'name' => $defaultName,
                'email' => $normalizedEmail,
                'password' => null,
                'role' => 'user',
                'is_active' => true,
                'profile_completed_at' => null,
                'terms_accepted_at' => null,
            ]);
        }

        return $existingUser;
    }
}
