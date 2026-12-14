<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminTurnstileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'admin-site-key',
            'services.turnstile.secret_key' => 'admin-secret',
            'services.turnstile.verify_url' => 'https://turnstile.test/siteverify',
        ]);

        RateLimiter::clear('admin-login:127.0.0.1|admin@opentrip.test');
    }

    public function test_admin_login_page_shows_turnstile_widget(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('cf-turnstile')
            ->assertSee('admin-site-key');
    }

    public function test_admin_login_is_rejected_without_turnstile_token(): void
    {
        $this->admin();

        $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'admin@opentrip.test',
                'password' => 'Password123!',
            ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('turnstile_token');

        $this->assertGuest();
    }

    public function test_admin_can_login_with_valid_turnstile_token(): void
    {
        Http::fake([
            'turnstile.test/*' => Http::response(['success' => true]),
        ]);

        $admin = $this->admin();

        $this->post(route('admin.login.post'), [
            'email' => $admin->email,
            'password' => 'Password123!',
            'turnstile_token' => 'valid-admin-token',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Captcha',
            'email' => 'admin@opentrip.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
