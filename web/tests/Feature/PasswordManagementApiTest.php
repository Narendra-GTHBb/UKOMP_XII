<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_update_requires_authentication_and_email_otp(): void
    {
        $this->postJson('/api/profile/password/otp/request')
            ->assertUnauthorized();

        $user = User::create([
            'name' => 'Google User',
            'email' => 'google-user@example.com',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $user->createToken('test-token')->plainTextToken;
        Mail::fake();

        $this->withToken($token)
            ->postJson('/api/profile/password/otp/request')
            ->assertOk()
            ->assertJsonPath('success', true);

        $otp = OtpCode::where('email', $user->email)->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->withToken($token)
            ->putJson('/api/profile/password', [
                'code' => '123456',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertNotNull($otp->fresh()->used_at);
    }

    public function test_invalid_otp_does_not_change_an_existing_password(): void
    {
        $user = User::create([
            'name' => 'Password User',
            'email' => 'password-user@example.com',
            'password' => 'old-password',
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $user->createToken('test-token')->plainTextToken;
        Mail::fake();

        $this->withToken($token)
            ->postJson('/api/profile/password/otp/request')
            ->assertOk();

        $otp = OtpCode::where('email', $user->email)->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->withToken($token)
            ->putJson('/api/profile/password', [
                'code' => '654321',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
