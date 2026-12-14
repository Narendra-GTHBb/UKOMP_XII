<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TurnstileSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.secret_key' => 'test-secret',
            'services.turnstile.verify_url' => 'https://turnstile.test/siteverify',
        ]);
    }

    public function test_api_login_requires_a_turnstile_token_when_enabled(): void
    {
        $user = $this->user();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['turnstile_token']);

        $this->assertDatabaseCount('otp_codes', 0);
    }

    public function test_api_login_passes_with_a_valid_turnstile_token(): void
    {
        Http::fake([
            'turnstile.test/*' => Http::response(['success' => true]),
        ]);

        $user = $this->user();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
            'turnstile_token' => 'valid-token',
        ])->assertStatus(202);

        $this->assertDatabaseCount('otp_codes', 1);
    }

    public function test_api_login_rejects_a_failed_turnstile_verification(): void
    {
        Http::fake([
            'turnstile.test/*' => Http::response(['success' => false]),
        ]);

        $user = $this->user();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
            'turnstile_token' => 'invalid-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['turnstile_token']);

        $this->assertDatabaseCount('otp_codes', 0);
    }

    public function test_api_registration_requires_a_turnstile_token_when_enabled(): void
    {
        $this->postJson('/api/auth/register', [
            'first_name' => 'Budi',
            'email' => 'captcha@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['turnstile_token']);
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Captcha User',
            'email' => 'captcha@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }
}
