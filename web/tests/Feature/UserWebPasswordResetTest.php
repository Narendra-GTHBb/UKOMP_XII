<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserWebPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_password_reset_uses_otp_then_saves_a_new_password(): void
    {
        Mail::fake();
        $user = User::create([
            'name' => 'Peserta Web',
            'email' => 'web-lupa@example.com',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->get('/login')->assertOk()->assertSee('Lupa password?')->assertSee(route('password.forgot'), false);
        $this->get(route('password.forgot'))->assertOk()->assertSee('Lupa password?');

        $this->post(route('password.forgot.send'), ['email' => 'web-lupa@example.com'])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHas('password_reset_email', 'web-lupa@example.com');

        $this->get(route('password.forgot'))->assertOk()->assertSee('Masukkan kode OTP');

        $otp = OtpCode::where('email', 'web-lupa@example.com')
            ->where('purpose', 'password_reset')
            ->latest('id')
            ->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->post(route('password.forgot.verify'), ['code' => '123456'])
            ->assertRedirect(route('password.forgot'));

        $this->get(route('password.forgot'))->assertOk()->assertSee('Buat password baru');

        $this->post(route('password.forgot.reset'), [
            'password' => 'PasswordBaru9!',
            'password_confirmation' => 'PasswordBaru9!',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('PasswordBaru9!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'web-lupa@example.com']);
    }

    public function test_web_password_reset_rejects_unknown_email(): void
    {
        Mail::fake();

        $this->post(route('password.forgot.send'), ['email' => 'tidak-ada@example.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_web_password_reset_rejects_a_weak_new_password(): void
    {
        Mail::fake();
        User::create([
            'name' => 'Peserta Web',
            'email' => 'web-lupa@example.com',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->post(route('password.forgot.send'), ['email' => 'web-lupa@example.com'])
            ->assertRedirect(route('password.forgot'));

        $otp = OtpCode::where('email', 'web-lupa@example.com')->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->post(route('password.forgot.verify'), ['code' => '123456'])
            ->assertRedirect(route('password.forgot'));

        $this->post(route('password.forgot.reset'), [
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])->assertSessionHasErrors('password');
    }
}
