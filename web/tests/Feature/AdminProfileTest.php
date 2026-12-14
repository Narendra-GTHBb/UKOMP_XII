<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Halaman Profil Admin: lihat, ubah data, dan ganti password akun sendiri.
 */
class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tripwise',
            'email' => 'admin.profile@test.com',
            'password' => Hash::make('Password123!'),
            'phone' => '081234567890',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_profile_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.profile'))
            ->assertStatus(200)
            ->assertSee('Akun Administrator')
            ->assertSee('Ganti Password')
            ->assertSee($admin->email);
    }

    public function test_guest_is_redirected_from_admin_profile(): void
    {
        $this->get(route('admin.profile'))->assertRedirect(route('login'));
    }

    public function test_user_role_cannot_open_admin_profile(): void
    {
        $user = User::create([
            'name' => 'Peserta Demo',
            'email' => 'peserta.profile@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.profile'))
            ->assertStatus(403);
    }

    public function test_admin_can_update_own_name_and_phone(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Nama Admin Baru',
                'phone' => '0812 9999 1234',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Nama Admin Baru', $admin->name);
        $this->assertSame('081299991234', $admin->phone);
    }

    public function test_email_cannot_be_changed_through_profile_update(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Admin Tripwise',
            'phone' => '081234567890',
            'email' => 'diubah@test.com',
        ]);

        $this->assertSame('admin.profile@test.com', $admin->refresh()->email);
    }

    public function test_profile_update_rejects_invalid_phone(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Tripwise',
                'phone' => '12345',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_admin_can_change_password_with_correct_current_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'Password123!',
                'password' => 'PasswordBaru456!',
                'password_confirmation' => 'PasswordBaru456!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru456!', $admin->refresh()->password));
    }

    public function test_password_change_is_rejected_when_current_password_is_wrong(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'SalahSekali123!',
                'password' => 'PasswordBaru456!',
                'password_confirmation' => 'PasswordBaru456!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Password123!', $admin->refresh()->password));
    }

    public function test_password_change_rejects_weak_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'Password123!',
                'password' => 'lemah',
                'password_confirmation' => 'lemah',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_password_change_rejects_same_password_as_before(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'Password123!',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('password');
    }
}
