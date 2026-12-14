<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_api_registration_rejects_weak_password_and_name_with_digits(): void
    {
        $this->postJson('/api/auth/register', [
            'first_name' => 'Budi123',
            'last_name' => 'Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'password']);
    }

    public function test_api_registration_accepts_strong_password_and_clean_name(): void
    {
        $this->postJson('/api/auth/register', [
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'email' => 'budi@example.com',
            'password' => 'Rahasia-Kuat9!',
            'password_confirmation' => 'Rahasia-Kuat9!',
        ])->assertStatus(202)
            ->assertJsonPath('data.email', 'budi@example.com');
    }

    public function test_api_profile_update_rejects_invalid_name_and_phone(): void
    {
        $user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('Rahasia-Kuat9!'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'name' => 'Budi 123',
                'phone' => 'abcdefgh',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone']);
    }

    public function test_api_profile_update_normalizes_indonesian_phone_numbers(): void
    {
        $user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('Rahasia-Kuat9!'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'name' => 'Budi Santoso',
                'phone' => '+62 812-3456-7890',
            ])->assertOk()
            ->assertJsonPath('data.phone', '081234567890');
    }

    public function test_web_registration_rejects_weak_password_and_name_with_digits(): void
    {
        $this->from('/register')->post('/register', [
            'first_name' => 'Budi123',
            'last_name' => 'Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['first_name', 'password']);
    }

    public function test_web_password_change_rejects_weak_password(): void
    {
        $user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('user.profile.password'), [
                'current_password' => 'Password123!',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Password123!', $user->fresh()->password));
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $email = 'throttle@example.com';
        RateLimiter::clear('user-login:127.0.0.1|'.$email);

        User::create([
            'name' => 'Throttle User',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'Salah-Total9!',
            ])->assertSessionHasErrors('password');
        }

        $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
    }
}
