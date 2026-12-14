<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleLoginApiTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(array $claims = []): void
    {
        config(['services.google.client_id' => 'tripwise-web-client']);

        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
                'aud' => 'tripwise-web-client',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) now()->addMinutes(5)->timestamp,
                'email_verified' => 'true',
                'email' => 'rina@example.com',
                'sub' => 'google-user-123',
            ], $claims)),
        ]);
    }

    public function test_google_login_for_an_already_linked_account_does_not_need_otp(): void
    {
        $this->fakeGoogle();
        Mail::fake();

        $user = User::create([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'google_id' => 'google-user-123',
            'password' => 'password',
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'rina@example.com');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame('google-user-123', $user->fresh()->google_id);
        Mail::assertNothingSent();
    }

    public function test_google_login_links_an_existing_email_without_otp(): void
    {
        $this->fakeGoogle();
        Mail::fake();

        $user = User::create([
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('google-user-123', $user->fresh()->google_id);
        Mail::assertNothingSent();
    }

    public function test_google_registration_creates_the_account_without_otp(): void
    {
        $this->fakeGoogle([
            'email' => 'new-user@example.com',
            'sub' => 'new-google-user',
            'name' => 'New Google User',
        ]);
        Mail::fake();

        $response = $this->postJson('/api/auth/google', ['id_token' => 'valid-token-for-new-user']);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'new-user@example.com');

        $user = User::where('email', 'new-user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('new-google-user', $user->google_id);
        $this->assertSame('New Google User', $user->name);
        $this->assertNull($user->profile_completed_at);
        $this->assertNotEmpty($response->json('data.token'));
        Mail::assertNothingSent();
    }

    public function test_google_login_rejects_token_for_another_client(): void
    {
        $this->fakeGoogle(['aud' => 'another-client']);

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
        $this->fakeGoogle([
            'email' => 'admin@example.com',
            'sub' => 'google-admin-123',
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

    public function test_google_login_rejects_email_linked_to_another_google_account(): void
    {
        $this->fakeGoogle([
            'email' => 'narendra@example.com',
            'sub' => 'real-google-subject',
        ]);
        $user = User::create([
            'name' => 'Narendra',
            'email' => 'narendra@example.com',
            'google_id' => 'legacy-demo-google-id',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'valid-google-id-token'])
            ->assertStatus(409);

        $this->assertSame('legacy-demo-google-id', $user->fresh()->google_id);
    }
}
