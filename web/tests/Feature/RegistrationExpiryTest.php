<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RegistrationExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function makeTrip(User $admin): TripPackage
    {
        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        return TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Uji Expiry',
            'slug' => 'trip-uji-expiry',
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 5,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);
    }

    private function makeRegistration(User $user, TripPackage $trip, array $overrides = []): TripRegistration
    {
        return TripRegistration::create(array_merge([
            'registration_code' => 'OT-EXP-'.uniqid(),
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta Uji',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081234567891',
            'amount' => 500000,
            'status' => 'menunggu_bayar',
            'expires_at' => now()->addMinutes(60),
        ], $overrides));
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'expiry-admin@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Peserta',
            'email' => 'expiry-user@test.com',
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    public function test_expired_registration_is_marked_kadaluarsa_when_listing(): void
    {
        $trip = $this->makeTrip($this->admin());
        $user = $this->user();
        $registration = $this->makeRegistration($user, $trip, [
            'expires_at' => now()->subMinutes(2),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/registrations')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'kadaluarsa');

        $this->assertDatabaseHas('trip_registrations', [
            'id' => $registration->id,
            'status' => 'kadaluarsa',
        ]);
    }

    public function test_payment_after_expiry_is_rejected(): void
    {
        $trip = $this->makeTrip($this->admin());
        $user = $this->user();
        $registration = $this->makeRegistration($user, $trip, [
            'expires_at' => now()->subMinute(),
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/registrations/{$registration->id}/pay", ['payment_method' => 'qris'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('trip_registrations', [
            'id' => $registration->id,
            'status' => 'kadaluarsa',
        ]);
    }

    public function test_user_can_register_again_after_previous_hold_expired(): void
    {
        $trip = $this->makeTrip($this->admin());
        $user = $this->user();

        $this->makeRegistration($user, $trip, [
            'expires_at' => now()->subMinute(),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/registrations', [
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta Uji',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081234567891',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'menunggu_bayar');

        $this->assertSame(2, TripRegistration::where('user_id', $user->id)->count());
        $this->assertSame(1, TripRegistration::where('user_id', $user->id)->where('status', 'menunggu_bayar')->count());
    }
}
