<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfileCompletionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_otp_user_is_asked_to_complete_profile_and_can_submit_it(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/otp/request', [
            'email' => 'peserta.baru@example.com',
        ])->assertOk();

        $otp = OtpCode::where('email', 'peserta.baru@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $verify = $this->postJson('/api/auth/otp/verify', [
            'email' => 'peserta.baru@example.com',
            'code' => '123456',
        ])->assertOk()
            ->assertJsonPath('data.user.profile_completed', false)
            ->assertJsonPath('data.user.terms_accepted', false);

        $token = $verify->json('data.token');

        $this->withToken($token)
            ->postJson('/api/profile/complete', [
                'first_name' => 'Budi',
                'last_name' => 'Santoso',
                'phone' => '0812-3456-7890',
                'terms_accepted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.phone', '0812-3456-7890')
            ->assertJsonPath('data.profile_completed', true)
            ->assertJsonPath('data.terms_accepted', true);

        $user = User::where('email', 'peserta.baru@example.com')->firstOrFail();
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame('0812-3456-7890', $user->phone);
        $this->assertNotNull($user->profile_completed_at);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_existing_completed_user_is_not_asked_to_complete_profile_again(): void
    {
        $user = User::create([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'role' => 'user',
            'is_active' => true,
            'profile_completed_at' => now(),
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.profile_completed', true);
    }

    public function test_profile_completion_requires_consent_and_a_valid_whatsapp_number(): void
    {
        $user = User::create([
            'name' => 'Peserta',
            'email' => 'validasi@example.com',
            'role' => 'user',
            'is_active' => true,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/profile/complete', [
                'first_name' => 'Peserta',
                'phone' => 'abc',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'terms_accepted']);

        $this->assertNull($user->fresh()->profile_completed_at);
    }

    public function test_new_google_user_gets_the_same_profile_completion_flow(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'google.baru@example.com',
                'sub' => 'google-new-123',
                'given_name' => 'Google',
                'family_name' => 'Baru',
            ]),
        ]);

        $google = $this->postJson('/api/auth/google', [
            'id_token' => 'valid-google-token',
        ])->assertStatus(202)
            ->assertJsonPath('data.registration_required', true);

        $otp = OtpCode::where('email', 'google.baru@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('654321')]);

        $verify = $this->postJson('/api/auth/google/registration/verify', [
            'registration_token' => $google->json('data.registration_token'),
            'code' => '654321',
        ])->assertCreated()
            ->assertJsonPath('data.user.name', 'Google Baru')
            ->assertJsonPath('data.user.profile_completed', false);

        $this->withToken($verify->json('data.token'))
            ->postJson('/api/profile/complete', [
                'first_name' => 'Google',
                'last_name' => 'Baru',
                'phone' => '081234567890',
                'terms_accepted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.profile_completed', true);
    }
}
