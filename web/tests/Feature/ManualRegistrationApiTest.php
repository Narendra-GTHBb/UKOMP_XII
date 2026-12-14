<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ManualRegistrationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_registration_creates_account_only_after_otp_verification(): void
    {
        Mail::fake();

        $register = $this->postJson('/api/auth/register', [
            'first_name' => 'Dewi',
            'last_name' => 'Lestari',
            'email' => 'dewi.baru@example.com',
            'password' => 'Rahasia-Kuat9!',
            'password_confirmation' => 'Rahasia-Kuat9!',
        ])->assertStatus(202)
            ->assertJsonPath('data.registration_required', true)
            ->assertJsonPath('data.email', 'dewi.baru@example.com');

        $this->assertDatabaseMissing('users', ['email' => 'dewi.baru@example.com']);
        $this->assertDatabaseHas('pending_registrations', ['email' => 'dewi.baru@example.com']);

        $otp = OtpCode::where('email', 'dewi.baru@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $verify = $this->postJson('/api/auth/register/verify', [
            'registration_token' => $register->json('data.registration_token'),
            'code' => '123456',
        ])->assertCreated()
            ->assertJsonPath('data.user.name', 'Dewi Lestari')
            ->assertJsonPath('data.user.email', 'dewi.baru@example.com')
            ->assertJsonPath('data.user.profile_completed', false)
            ->assertJsonPath('data.user.terms_accepted', false);

        $user = User::where('email', 'dewi.baru@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Rahasia-Kuat9!', $user->password));
        $this->assertNotSame('Rahasia-Kuat9!', $user->password);
        $this->assertDatabaseMissing('pending_registrations', ['email' => 'dewi.baru@example.com']);
        $this->assertNotEmpty($verify->json('data.token'));

        $this->withToken($verify->json('data.token'))
            ->postJson('/api/profile/complete', [
                'first_name' => 'Dewi',
                'last_name' => 'Lestari',
                'phone' => '081234567890',
                'terms_accepted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.profile_completed', true);
    }

    public function test_manual_registration_rejects_an_email_that_is_already_registered(): void
    {
        User::create([
            'name' => 'Sudah Ada',
            'email' => 'sudah@example.com',
            'password' => 'password-lama',
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/register', [
            'first_name' => 'Sudah',
            'email' => 'sudah@example.com',
            'password' => 'Password-Baru9!',
            'password_confirmation' => 'Password-Baru9!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseMissing('pending_registrations', ['email' => 'sudah@example.com']);
    }

    public function test_manual_registration_validates_password_confirmation_and_email(): void
    {
        $this->postJson('/api/auth/register', [
            'first_name' => 'Dewi',
            'email' => 'bukan-email',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_registration_verification_rejects_an_unknown_token(): void
    {
        $this->postJson('/api/auth/register/verify', [
            'registration_token' => str_repeat('a', 64),
            'code' => '123456',
        ])->assertUnauthorized();
    }
}
