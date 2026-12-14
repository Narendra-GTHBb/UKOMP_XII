<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * P2: akun nonaktif harus langsung kehilangan akses (API token & session web),
 * dan token API memiliki masa berlaku.
 */
class InactiveAccountTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(bool $active = true): User
    {
        return User::create([
            'name' => 'Peserta Aktif',
            'email' => 'peserta.aktif@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => $active,
        ]);
    }

    private function makeRegistration(User $user): TripRegistration
    {
        $category = Category::create(['name' => 'Danau', 'slug' => 'danau-aktif']);
        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Danau',
            'slug' => 'trip-danau',
            'destination' => 'Danau Toba',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'price' => 400000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $user->id,
        ]);

        return TripRegistration::create([
            'registration_code' => 'OT-AKTIF-0001',
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta Aktif',
            'nik' => '320101010190000111',
            'phone' => '081234567801',
            'emergency_name' => 'Kontak',
            'emergency_phone' => '081122334401',
            'amount' => 400000,
            'pax_count' => 1,
            'status' => 'terdaftar',
            'paid_at' => now(),
        ]);
    }

    public function test_token_api_akun_nonaktif_ditolak_dan_dicabut(): void
    {
        $user = $this->makeUser();
        $this->makeRegistration($user);

        $token = $user->createToken('apk')->plainTextToken;
        $this->assertSame(1, $user->tokens()->count());

        // Admin menonaktifkan akun.
        $user->update(['is_active' => false]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/registrations')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // Token dicabut, jadi percobaan berikutnya sudah tidak terautentikasi.
        $this->assertSame(0, $user->fresh()->tokens()->count());
    }

    public function test_akun_aktif_tetap_bisa_akses_api(): void
    {
        $user = $this->makeUser();
        $this->makeRegistration($user);

        $token = $user->createToken('apk')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/registrations')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_session_web_akun_nonaktif_diputus(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get(route('user.dashboard'))->assertStatus(200);

        $user->update(['is_active' => false]);

        $this->actingAs($user->fresh())
            ->get(route('user.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_session_admin_nonaktif_diputus(): void
    {
        $admin = User::create([
            'name' => 'Admin Nonaktif',
            'email' => 'admin.nonaktif@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);

        $admin->update(['is_active' => false]);

        $this->actingAs($admin->fresh())
            ->get(route('admin.users.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_token_api_kedaluwarsa_setelah_30_hari(): void
    {
        // 43200 menit = 30 hari. Nilai null berarti token berlaku selamanya.
        $this->assertSame(43200, config('sanctum.expiration'));

        $user = $this->makeUser();
        $this->makeRegistration($user);

        $newToken = $user->createToken('apk');
        $this->withHeader('Authorization', 'Bearer '.$newToken->plainTextToken)
            ->getJson('/api/registrations')
            ->assertStatus(200);

        // Token berumur 31 hari harus ditolak walau belum dicabut.
        $oldToken = $user->createToken('apk-lama');
        $oldToken->accessToken->forceFill(['created_at' => now()->subDays(31)])->save();

        // Guard Sanctum menyimpan user hasil resolusi sebelumnya; reset agar
        // permintaan berikutnya benar-benar memvalidasi ulang token.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$oldToken->plainTextToken)
            ->getJson('/api/registrations')
            ->assertStatus(401);
    }
}
