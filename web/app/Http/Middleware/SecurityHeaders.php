<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Header keamanan untuk semua respons web (admin & portal user).
 *
 * Lapisan ini bukan pengganti validasi di controller, tetapi menutup kelas
 * serangan yang tidak bisa dicegah dari kode fitur:
 * - Clickjacking (X-Frame-Options + CSP frame-ancestors)
 * - MIME sniffing (X-Content-Type-Options)
 * - Kebocoran URL/referrer ke situs luar (Referrer-Policy)
 * - Pemuatan script/style dari domain asing (CSP)
 * - Downgrade HTTP -> HTTPS pada produksi (HSTS, hanya saat sudah HTTPS)
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.enabled', true)) {
            return $response;
        }

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $headers = $response->headers;

        // Cegah halaman dirender di dalam iframe situs lain.
        if (! $headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', (string) config('security.frame_options', 'SAMEORIGIN'));
        }

        // Cegah browser menebak tipe konten (mis. file upload dibaca sebagai HTML).
        $headers->set('X-Content-Type-Options', 'nosniff');

        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', (string) config('security.referrer_policy', 'strict-origin-when-cross-origin'));
        }

        if (! $headers->has('Permissions-Policy')) {
            $headers->set('Permissions-Policy', (string) config('security.permissions_policy', 'camera=(), microphone=(), geolocation=()'));
        }

        // HSTS hanya bermakna (dan hanya aman) bila koneksi sudah HTTPS.
        if ($request->isSecure() && config('security.hsts', true)) {
            $headers->set(
                'Strict-Transport-Security',
                'max-age='.(int) config('security.hsts_max_age', 31536000).'; includeSubDomains'
            );
        }

        // CSP hanya untuk dokumen HTML; respons JSON/download tidak butuh.
        if (config('security.csp_enabled', true) && $this->isHtml($response)) {
            $headers->set('Content-Security-Policy', $this->buildCsp());
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('Content-Type'), 'text/html');
    }

    private function buildCsp(): string
    {
        $directives = [];

        foreach ((array) config('security.csp', []) as $directive => $sources) {
            $values = array_values(array_filter((array) $sources, static fn ($value) => $value !== ''));

            if ($values === []) {
                continue;
            }

            $directives[] = $directive.' '.implode(' ', $values);
        }

        return implode('; ', $directives);
    }
}
