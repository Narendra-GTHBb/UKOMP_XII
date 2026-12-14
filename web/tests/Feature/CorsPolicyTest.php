<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P5: CORS hanya mengizinkan origin aplikasi sendiri.
 *
 * API memakai Bearer token (bukan cookie), sehingga origin asing tidak perlu
 * diizinkan untuk membaca respons.
 */
class CorsPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_origin_asing_tidak_diizinkan(): void
    {
        $response = $this->withHeader('Origin', 'https://situs-jahat.example')
            ->getJson('/api/trips');

        $this->assertStringNotContainsString(
            'situs-jahat.example',
            (string) $response->headers->get('Access-Control-Allow-Origin')
        );
    }

    public function test_origin_aplikasi_sendiri_diizinkan(): void
    {
        $origin = rtrim((string) config('app.url'), '/');

        $response = $this->withHeader('Origin', $origin)->getJson('/api/trips');

        $this->assertSame($origin, $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_preflight_dari_origin_asing_tidak_membuka_akses(): void
    {
        $response = $this->withHeader('Origin', 'https://situs-jahat.example')
            ->withHeader('Access-Control-Request-Method', 'POST')
            ->options('/api/auth/login');

        $allowOrigin = (string) $response->headers->get('Access-Control-Allow-Origin');
        $this->assertStringNotContainsString('situs-jahat.example', $allowOrigin);
    }

    public function test_cookie_lintas_origin_tidak_diizinkan(): void
    {
        $this->assertFalse((bool) config('cors.supports_credentials'));
    }
}
