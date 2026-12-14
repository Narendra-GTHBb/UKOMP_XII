<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OtpCode;
use App\Models\TripPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OpenTripApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_categories_and_trips(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Gunung',
            'slug' => 'gunung',
        ]);

        TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Bromo Tour',
            'slug' => 'bromo-tour',
            'destination' => 'Bromo',
            'description' => 'Eksplor Bromo',
            'itinerary' => 'Itinerary Bromo',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $resCategories = $this->getJson('/api/categories');
        $resCategories->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Gunung');

        $resTrips = $this->getJson('/api/trips');
        $resTrips->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Bromo Tour')
            ->assertJsonPath('data.0.available_slots', 10);
    }

    public function test_otp_flow_and_registration(): void
    {
        User::create([
            'name' => 'Peserta Baru',
            'email' => 'peserta_baru@gmail.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // 1. Login dengan password, lalu OTP dikirim
        $reqRes = $this->postJson('/api/auth/login', [
            'email' => 'peserta_baru@gmail.com',
            'password' => 'Password123!',
        ]);
        $reqRes->assertStatus(202)
            ->assertJson(['success' => true]);

        // Cek kode OTP yang tergenerate di DB
        $otp = OtpCode::where('email', 'peserta_baru@gmail.com')->first();
        $this->assertNotNull($otp);

        // Ambil plain code simulasi dengan override hash untuk test
        $plainCode = '123456';
        $otp->update(['code_hash' => Hash::make($plainCode)]);

        // 2. Verify OTP
        $verifyRes = $this->postJson('/api/auth/otp/verify', [
            'email' => 'peserta_baru@gmail.com',
            'code' => $plainCode,
        ]);

        $verifyRes->assertStatus(200)
            ->assertJsonPath('success', true);

        $token = $verifyRes->json('data.token');
        $this->assertNotEmpty($token);

        // 3. User profil via token
        $userRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');
        $userRes->assertStatus(200)
            ->assertJsonPath('data.email', 'peserta_baru@gmail.com');
    }

    public function test_profile_update_can_clear_phone_number(): void
    {
        $user = User::create([
            'name' => 'Profile User',
            'email' => 'profile-user@test.com',
            'phone' => '08123456789',
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile', [
                'name' => 'Profile User',
                'phone' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.phone', null);

        $this->assertNull($user->fresh()->phone);
    }

    public function test_trip_registration_and_quota_via_api(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin2@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Pantai',
            'slug' => 'pantai',
        ]);

        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Bali',
            'slug' => 'trip-bali',
            'destination' => 'Bali',
            'description' => 'Eksplor Pantai Bali',
            'itinerary' => 'Hari 1-3',
            'departure_date' => now()->addDays(7)->toDateString(),
            'return_date' => now()->addDays(9)->toDateString(),
            'price' => 750000,
            'quota' => 1, // Hanya 1 slot
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $user1 = User::create([
            'name' => 'User Satu',
            'email' => 'user1@test.com',
            'role' => 'user',
        ]);
        $token1 = $user1->createToken('test-token')->plainTextToken;

        // Pendaftaran 1 (sukses)
        $resReg1 = $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson('/api/registrations', [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Satu',
                'nik' => '3201010101900001',
                'phone' => '08123456789',
                'emergency_name' => 'Bapak Satu',
                'emergency_phone' => '08123456780',
            ]);

        $resReg1->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant_name', 'Peserta Satu');

        $regId1 = $resReg1->json('data.id');
        $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson("/api/registrations/{$regId1}")
            ->assertOk()
            ->assertJsonPath('data.trip_package.title', 'Trip Bali')
            ->assertJsonPath('data.trip_package.duration', '3H 2M');

        // Cek sisa kuota jadi 0
        $resTrip = $this->getJson("/api/trips/{$trip->id}");
        $resTrip->assertStatus(200)
            ->assertJsonPath('data.available_slots', 0);

        // Pendaftaran 2 oleh user lain (harus ditolak karena kuota penuh)
        $user2 = User::create([
            'name' => 'User Dua',
            'email' => 'user2@test.com',
            'role' => 'user',
        ]);
        $token2 = $user2->createToken('test-token-2')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token2}")
            ->postJson('/api/registrations', [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Dua',
                'nik' => '3201010101900002',
                'phone' => '123',
                'emergency_name' => 'Ibu Dua',
                'emergency_phone' => '123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'emergency_phone']);

        $resReg2 = $this->withHeader('Authorization', "Bearer {$token2}")
            ->postJson('/api/registrations', [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Dua',
                'nik' => '3201010101900002',
                'phone' => '08123456788',
                'emergency_name' => 'Ibu Dua',
                'emergency_phone' => '08123456787',
            ]);

        $resReg2->assertStatus(422)
            ->assertJsonValidationErrors(['trip_package_id']);

        // User 1 membatalkan pendaftarannya
        $resCancel = $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson("/api/registrations/{$regId1}/cancel");

        $resCancel->assertStatus(200)
            ->assertJsonPath('success', true);

        // Sekarang slot harus kembali tersedia (1)
        $resTripAfterCancel = $this->getJson("/api/trips/{$trip->id}");
        $resTripAfterCancel->assertStatus(200)
            ->assertJsonPath('data.available_slots', 1);
    }
}
