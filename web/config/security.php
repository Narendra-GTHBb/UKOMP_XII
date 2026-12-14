<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    |
    | Header pertahanan lapis kedua untuk halaman web (admin & user). Semua
    | nilai dapat diubah lewat .env agar mudah disesuaikan saat produksi
    | (mis. mengaktifkan HSTS setelah HTTPS terpasang).
    |
    */

    'enabled' => env('SECURITY_HEADERS_ENABLED', true),

    // X-Frame-Options mencegah halaman di-iframe situs lain (clickjacking).
    'frame_options' => env('SECURITY_FRAME_OPTIONS', 'SAMEORIGIN'),

    'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),

    // HSTS hanya dikirim saat request sudah HTTPS (lihat middleware).
    'hsts' => env('SECURITY_HSTS_ENABLED', true),
    'hsts_max_age' => env('SECURITY_HSTS_MAX_AGE', 31536000),

    'permissions_policy' => 'camera=(), microphone=(), geolocation=(), usb=(), magnetometer=(), gyroscope=()',

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | Host di bawah ini adalah resource pihak ketiga yang memang dipakai
    | aplikasi:
    | - Midtrans Snap (script + iframe pembayaran)
    | - Cloudflare Turnstile (CAPTCHA login admin & user)
    | - Google Fonts + Material Symbols
    | - Alpine.js (jsDelivr) dan Tailwind Play CDN (halaman tiket publik)
    |
    | 'unsafe-inline' pada script-src masih diperlukan karena halaman admin
    | memakai blok <script> inline. Tahap berikutnya: migrasi ke CSP nonce.
    |
    */

    'csp_enabled' => env('SECURITY_CSP_ENABLED', true),

    'csp' => [
        'default-src' => ["'self'"],
        'script-src' => [
            "'self'",
            "'unsafe-inline'",
            'https://cdn.jsdelivr.net',
            'https://cdn.tailwindcss.com',
            'https://challenges.cloudflare.com',
            'https://app.sandbox.midtrans.com',
            'https://app.midtrans.com',
        ],
        'style-src' => [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://cdn.jsdelivr.net',
        ],
        'font-src' => [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
        ],
        'img-src' => [
            "'self'",
            'data:',
            'blob:',
            // Foto paket trip memakai URL https eksternal (mis. Unsplash) yang
            // diisi admin lewat form.
            'https:',
        ],
        'connect-src' => [
            "'self'",
            'https://api.sandbox.midtrans.com',
            'https://api.midtrans.com',
            'https://challenges.cloudflare.com',
        ],
        'frame-src' => [
            "'self'",
            'https://challenges.cloudflare.com',
            'https://app.sandbox.midtrans.com',
            'https://app.midtrans.com',
        ],
        'form-action' => ["'self'"],
        'base-uri' => ["'self'"],
        'object-src' => ["'none'"],
        'frame-ancestors' => ["'self'"],
    ],
];
