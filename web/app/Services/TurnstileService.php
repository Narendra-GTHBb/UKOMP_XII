<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class TurnstileService
{
    /**
     * Verifikasi token Cloudflare Turnstile. Gagal tertutup (fail closed):
     * bila layanan aktif tetapi token/secret tidak valid, permintaan ditolak.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! config('services.turnstile.enabled')) {
            return true;
        }

        $secret = (string) config('services.turnstile.secret_key');

        if ($token === null || trim($token) === '' || $secret === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post((string) config('services.turnstile.verify_url'), [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]);

            return $response->successful()
                && (bool) ($response->json('success') ?? false);
        } catch (Throwable) {
            return false;
        }
    }
}
