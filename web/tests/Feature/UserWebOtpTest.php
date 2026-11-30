<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserWebOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_view_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Tripwise');
        $response->assertSee('Masuk dengan Google');
        $response->assertSee('action="'.route('login.post').'"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_otp_page_uses_the_existing_verification_and_resend_routes(): void
    {
        $response = $this->withSession([
            'otp_email' => 'peserta@example.com',
            'otp_action' => 'login',
        ])->get(route('otp.verify.form'));

        $response->assertOk()
            ->assertSee('action="'.route('otp.verify').'"', false)
            ->assertSee('action="'.route('otp.send').'"', false)
            ->assertSee('action="'.route('otp.reset').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="code"', false);

        preg_match_all('/<input\b[^>]*\bdata-otp-digit(?:\s|>)/', $response->getContent(), $digitInputs);
        $this->assertCount(6, $digitInputs[0]);
    }

    public function test_can_request_otp_and_verify_to_auto_register_and_login(): void
    {
        // 1. Request OTP
        $response = $this->post('/otp/send', [
            'email' => 'calon_peserta@test.com',
        ]);

        $response->assertRedirect(route('otp.verify.form'));
        $this->assertEquals('calon_peserta@test.com', session('otp_email'));

        // Ambil kode OTP dari database
        $otp = OtpCode::where('email', 'calon_peserta@test.com')->latest('id')->first();
        $this->assertNotNull($otp);

        // Simulasi hash kode '123456'
        $otp->update(['code_hash' => Hash::make('123456')]);

        // 2. Submit verifikasi OTP
        $verifyResponse = $this->post('/otp/verify', [
            'email' => 'calon_peserta@test.com',
            'code' => '123456',
        ]);

        $verifyResponse->assertRedirect(route('user.dashboard'));

        // Buktikan user otomatis terdaftar (Register via OTP)
        $user = User::where('email', 'calon_peserta@test.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('user', $user->role);

        // Buktikan user sedang authenticated
        $this->assertAuthenticatedAs($user);
    }
}
