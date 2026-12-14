<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Header keamanan (P1): X-Frame-Options, nosniff, Referrer-Policy,
 * Permissions-Policy, CSP, dan HSTS hanya saat HTTPS.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Header',
            'email' => 'admin.header@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_halaman_publik_mengirim_header_keamanan(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_csp_memuat_allowlist_yang_dibutuhkan(): void
    {
        $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');

        // Pembayaran & CAPTCHA harus tetap boleh, kalau tidak fitur akan rusak.
        $this->assertStringContainsString('https://app.sandbox.midtrans.com', $csp);
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
        $this->assertStringContainsString('https://fonts.gstatic.com', $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        // Foto trip dari URL eksternal (Unsplash) harus diizinkan, kalau tidak
        // gambar paket tidak muncul di halaman publik.
        $this->assertMatchesRegularExpression('/img-src[^;]*https:/', $csp);
    }

    public function test_halaman_login_admin_mengirim_header_keamanan(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_halaman_admin_setelah_login_tetap_terlindungi(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_respons_json_api_tidak_membawa_csp(): void
    {
        $response = $this->getJson('/api/trips');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNull($response->headers->get('Content-Security-Policy'));
    }

    public function test_halaman_pembayaran_midtrans_tetap_diizinkan_csp(): void
    {
        $user = User::create([
            'name' => 'Pembayar',
            'email' => 'pembayar.csp@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = \App\Models\Category::create(['name' => 'Pantai', 'slug' => 'pantai-csp']);

        $trip = \App\Models\TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip CSP Pembayaran',
            'slug' => 'trip-csp-pembayaran',
            'destination' => 'Bali',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(7)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
            'price' => 750000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $user->id,
        ]);

        $registration = \App\Models\TripRegistration::create([
            'registration_code' => 'OT-CSP-0001',
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Pembayar CSP',
            'nik' => '320101010190000199',
            'phone' => '081234567899',
            'emergency_name' => 'Kontak',
            'emergency_phone' => '081122334499',
            'amount' => 750000,
            'pax_count' => 1,
            'status' => 'menunggu_bayar',
            'expires_at' => now()->addHour(),
        ]);

        $response = $this->actingAs($user)->get(route('user.bookings.show', $registration));

        $response->assertStatus(200);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $html = $response->getContent();

        // Halaman memang memuat Snap dari Midtrans...
        $this->assertStringContainsString('app.sandbox.midtrans.com/snap/snap.js', $html);
        // ...dan host tersebut diizinkan CSP, jadi tidak akan diblokir browser.
        $this->assertStringContainsString('script-src', $csp);
        $this->assertMatchesRegularExpression('/script-src[^;]*https:\/\/app\.sandbox\.midtrans\.com/', $csp);
        $this->assertMatchesRegularExpression('/frame-src[^;]*https:\/\/app\.sandbox\.midtrans\.com/', $csp);
        $this->assertMatchesRegularExpression('/connect-src[^;]*https:\/\/api\.sandbox\.midtrans\.com/', $csp);
    }

    public function test_halaman_login_admin_turnstile_diizinkan_csp(): void
    {
        // Turnstile hanya dirender bila fitur aktif (di test default-nya mati).
        config(['services.turnstile.enabled' => true]);

        $response = $this->get(route('admin.login'));

        $this->assertStringContainsString('challenges.cloudflare.com', (string) $response->getContent());
        $this->assertMatchesRegularExpression(
            '/script-src[^;]*https:\/\/challenges\.cloudflare\.com/',
            (string) $response->headers->get('Content-Security-Policy')
        );
        $this->assertMatchesRegularExpression(
            '/frame-src[^;]*https:\/\/challenges\.cloudflare\.com/',
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_hsts_hanya_dikirim_saat_https(): void
    {
        $this->assertNull($this->get('/')->headers->get('Strict-Transport-Security'));

        $secure = $this->get('https://localhost/');
        $this->assertStringContainsString('max-age=', (string) $secure->headers->get('Strict-Transport-Security'));
    }

    public function test_header_bisa_dimatikan_lewat_config(): void
    {
        config(['security.enabled' => false]);

        $response = $this->get('/');

        $this->assertNull($response->headers->get('X-Frame-Options'));
        $this->assertNull($response->headers->get('Content-Security-Policy'));
    }

    public function test_csp_bisa_dimatikan_tanpa_mematikan_header_lain(): void
    {
        config(['security.csp_enabled' => false]);

        $response = $this->get('/');

        $this->assertNull($response->headers->get('Content-Security-Policy'));
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
