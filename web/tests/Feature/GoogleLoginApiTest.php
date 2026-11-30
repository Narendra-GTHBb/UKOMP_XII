<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleLoginApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_requires_otp_for_an_already_linked_account(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'rina@example.com',
                'sub' => 'google-user-123',
            ]),
        ]);

        $user = User::create([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'google_id' => 'google-user-123',
            'password' => 'password',
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token']);

        $response->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration_required', true)
            ->assertJsonPath('data.verification_action', 'login')
            ->assertJsonPath('data.email', 'rina@example.com');

        $this->assertDatabaseHas('pending_google_registrations', ['email' => 'rina@example.com']);
        $otp = OtpCode::where('email', 'rina@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $verifyResponse = $this->postJson('/api/auth/google/registration/verify', [
            'registration_token' => $response->json('data.registration_token'),
            'code' => '123456',
        ]);
        $verifyResponse->assertCreated()
            ->assertJsonPath('data.user.email', 'rina@example.com');

        $this->assertNotEmpty($verifyResponse->json('data.token'));
        $this->assertSame('google-user-123', $user->fresh()->google_id);
    }

    public function test_google_login_requires_otp_before_linking_an_existing_email(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'rina@example.com',
                'sub' => 'google-user-123',
            ]),
        ]);

        $user = User::create([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token']);
        $response->assertStatus(202)
            ->assertJsonPath('data.verification_action', 'link');
        $this->assertNull($user->fresh()->google_id);

        $otp = OtpCode::where('email', 'rina@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->postJson('/api/auth/google/registration/verify', [
            'registration_token' => $response->json('data.registration_token'),
            'code' => '123456',
        ])->assertCreated();

        $this->assertSame('google-user-123', $user->fresh()->google_id);
    }

    public function test_google_login_rejects_token_for_another_client(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'another-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'rina@example.com',
                'sub' => 'google-user-123',
            ]),
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'wrong-audience-token'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_google_login_rejects_expired_and_unverified_email_tokens(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);

        foreach ([
            [
                'exp' => (string) now()->subMinute()->timestamp,
                'email_verified' => 'true',
            ],
            [
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'false',
            ],
        ] as $claims) {
            Http::fake([
                'oauth2.googleapis.com/tokeninfo*' => Http::response([
                    'aud' => 'tripwise-web-client',
                    'iss' => 'https://accounts.google.com',
                    'exp' => $claims['exp'],
                    'email_verified' => $claims['email_verified'],
                    'email' => 'rina@example.com',
                    'sub' => 'google-user-123',
                ]),
            ]);

            $this->postJson('/api/auth/google', ['id_token' => 'invalid-google-id-token'])
                ->assertUnauthorized();
        }
    }

    public function test_google_login_rejects_admin_accounts(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'admin@example.com',
                'sub' => 'google-admin-123',
            ]),
        ]);
        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'valid-admin-token'])
            ->assertForbidden();
    }

    public function test_google_registration_requires_email_otp_before_creating_account(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'new-user@example.com',
                'sub' => 'new-google-user',
                'name' => 'New Google User',
            ]),
        ]);

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-token-for-new-user']);
        $response->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration_required', true)
            ->assertJsonPath('data.email', 'new-user@example.com');

        $this->assertDatabaseMissing('users', ['email' => 'new-user@example.com']);
        $otp = OtpCode::where('email', 'new-user@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('123456')]);

        $registrationResponse = $this->postJson('/api/auth/google/registration/verify', [
            'registration_token' => $response->json('data.registration_token'),
            'code' => '123456',
        ]);
        $registrationResponse->assertCreated()
            ->assertJsonPath('data.user.email', 'new-user@example.com');

        $user = User::where('email', 'new-user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('new-google-user', $user->google_id);
        $this->assertSame('New Google User', $user->name);
        $this->assertDatabaseMissing('pending_google_registrations', [
            'email' => 'new-user@example.com',
        ]);
        $this->assertNotEmpty($registrationResponse->json('data.token'));
    }

    public function test_google_login_can_relink_legacy_account_after_email_otp(): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'narendra@example.com',
                'sub' => 'real-google-subject',
            ]),
        ]);
        $user = User::create([
            'name' => 'Narendra',
            'email' => 'narendra@example.com',
            'google_id' => 'legacy-demo-google-id',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token']);
        $response->assertStatus(202)
            ->assertJsonPath('data.registration_required', true)
            ->assertJsonPath('data.verification_action', 'link');

        $otp = OtpCode::where('email', 'narendra@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->postJson('/api/auth/google/registration/verify', [
            'registration_token' => $response->json('data.registration_token'),
            'code' => '123456',
        ])->assertCreated();

        $this->assertSame($user->id, $user->fresh()->id);
        $this->assertSame('real-google-subject', $user->fresh()->google_id);
    }
}
