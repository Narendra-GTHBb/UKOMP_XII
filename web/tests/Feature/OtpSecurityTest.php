<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_plaintext_is_not_written_to_the_log(): void
    {
        Mail::fake();
        Log::spy();

        $result = app(OtpService::class)->requestOtp('rahasia-otp@example.com');

        $this->assertSame(
            'Jika email valid, kode OTP telah dikirimkan ke email Anda.',
            $result['message'],
        );
        $this->assertDatabaseHas('otp_codes', ['email' => 'rahasia-otp@example.com']);

        // Regresi: kode OTP plaintext tidak boleh dicatat sebagai log info/debug.
        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
    }

    public function test_otp_is_rolled_back_when_mail_delivery_fails(): void
    {
        Mail::shouldReceive('html')
            ->once()
            ->andThrow(new \RuntimeException('SMTP unavailable'));

        try {
            app(OtpService::class)->requestOtp('gagal-kirim@example.com');
            $this->fail('OTP request should fail when mail delivery fails.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }

        $this->assertDatabaseMissing('otp_codes', ['email' => 'gagal-kirim@example.com']);
    }

    public function test_otp_request_response_does_not_reveal_whether_email_is_registered(): void
    {
        Mail::fake();

        User::create([
            'name' => 'User Terdaftar',
            'email' => 'terdaftar@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $known = $this->postJson('/api/auth/otp/request', ['email' => 'terdaftar@example.com']);
        $unknown = $this->postJson('/api/auth/otp/request', ['email' => 'belum-terdaftar@example.com']);

        $known->assertOk()->assertJsonPath('success', true);
        $unknown->assertOk()->assertJsonPath('success', true);

        $this->assertSame(
            $known->json('message'),
            $unknown->json('message'),
        );
    }

    public function test_otp_verification_is_locked_after_five_failed_attempts(): void
    {
        Mail::fake();

        User::create([
            'name' => 'User OTP',
            'email' => 'batas-otp@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        app(OtpService::class)->requestOtp('batas-otp@example.com');

        $otp = OtpCode::where('email', 'batas-otp@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/auth/otp/verify', [
                'email' => 'batas-otp@example.com',
                'code' => '000000',
            ])->assertStatus(422);
        }

        $otp->refresh();
        $this->assertSame(5, $otp->attempts);

        // Kode yang benar pun tidak boleh dipakai setelah batas percobaan tercapai.
        $this->postJson('/api/auth/otp/verify', [
            'email' => 'batas-otp@example.com',
            'code' => '123456',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->assertSame(0, User::where('email', 'batas-otp@example.com')->firstOrFail()->tokens()->count());
    }

    public function test_otp_request_endpoint_is_rate_limited_per_ip(): void
    {
        Mail::fake();

        for ($request = 1; $request <= 5; $request++) {
            $this->postJson('/api/auth/otp/request', [
                'email' => "spam-{$request}@example.com",
            ])->assertOk();
        }

        $this->postJson('/api/auth/otp/request', [
            'email' => 'spam-keenam@example.com',
        ])->assertStatus(429)->assertJsonPath('success', false);
    }
}
