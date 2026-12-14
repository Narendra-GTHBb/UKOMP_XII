<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'lupa@example.com'): User
    {
        return User::create([
            'name' => 'Peserta Lupa',
            'email' => $email,
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    private function requestAndVerifyOtp(string $email): string
    {
        $this->postJson('/api/auth/password/forgot', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('success', true);

        $otp = OtpCode::where('email', $email)
            ->where('purpose', 'password_reset')
            ->latest('id')
            ->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        return $this->postJson('/api/auth/password/forgot/verify', [
            'email' => $email,
            'code' => '123456',
        ])->assertOk()
            ->json('data.reset_token');
    }

    public function test_forgot_password_sends_a_reset_otp_and_reset_changes_the_password(): void
    {
        Mail::fake();
        $user = $this->makeUser();

        $resetToken = $this->requestAndVerifyOtp('lupa@example.com');
        $this->assertNotEmpty($resetToken);

        $response = $this->postJson('/api/auth/password/reset', [
            'email' => 'lupa@example.com',
            'reset_token' => $resetToken,
            'password' => 'PasswordBaru9!',
            'password_confirmation' => 'PasswordBaru9!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'lupa@example.com');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertTrue(Hash::check('PasswordBaru9!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'lupa@example.com']);

        $this->travel(16)->seconds();

        $this->postJson('/api/auth/login', [
            'email' => 'lupa@example.com',
            'password' => 'PasswordLama1!',
        ])->assertUnprocessable();

        $this->postJson('/api/auth/login', [
            'email' => 'lupa@example.com',
            'password' => 'PasswordBaru9!',
        ])->assertStatus(202)
            ->assertJsonPath('data.verification_action', 'login');
    }

    public function test_login_otp_cannot_be_used_for_password_reset(): void
    {
        Mail::fake();
        $this->makeUser();

        $this->postJson('/api/auth/login', [
            'email' => 'lupa@example.com',
            'password' => 'PasswordLama1!',
        ])->assertStatus(202);

        $loginOtp = OtpCode::where('email', 'lupa@example.com')
            ->where('purpose', 'login')
            ->latest('id')
            ->firstOrFail();
        $loginOtp->update(['code_hash' => Hash::make('654321')]);

        $this->postJson('/api/auth/password/forgot/verify', [
            'email' => 'lupa@example.com',
            'code' => '654321',
        ])->assertUnprocessable();
    }

    public function test_forgot_password_rejects_an_unknown_email(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/password/forgot', ['email' => 'tidak-ada@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        Mail::fake();
        $this->makeUser();
        $resetToken = $this->requestAndVerifyOtp('lupa@example.com');

        $this->travel(11)->minutes();

        $this->postJson('/api/auth/password/reset', [
            'email' => 'lupa@example.com',
            'reset_token' => $resetToken,
            'password' => 'PasswordBaru9!',
            'password_confirmation' => 'PasswordBaru9!',
        ])->assertUnprocessable();
    }

    public function test_weak_new_password_is_rejected(): void
    {
        Mail::fake();
        $this->makeUser();
        $resetToken = $this->requestAndVerifyOtp('lupa@example.com');

        $this->postJson('/api/auth/password/reset', [
            'email' => 'lupa@example.com',
            'reset_token' => $resetToken,
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])->assertUnprocessable();
    }
}
