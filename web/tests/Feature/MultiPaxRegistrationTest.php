<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Services\RegistrationService;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MultiPaxRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'pax@test.com'): User
    {
        return User::create([
            'name' => 'Pemesan',
            'email' => $email,
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    private function trip(array $overrides = []): TripPackage
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'pax-admin@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung-pax']);

        return TripPackage::create(array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Multi Pax',
            'slug' => 'trip-multi-pax',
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
        ], $overrides));
    }

    private function payload(TripPackage $trip, int $paxCount = 1, array $passengers = []): array
    {
        return [
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta Utama',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081234567891',
            'pax_count' => $paxCount,
            'passengers' => $passengers,
        ];
    }

    public function test_three_pax_order_charges_total_price_and_reduces_quota_by_three(): void
    {
        $user = $this->user();
        $trip = $this->trip();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/registrations', $this->payload($trip, 3, [
            ['name' => 'Peserta Dua', 'nik' => '3201010101900002', 'phone' => '081234567892'],
            ['name' => 'Peserta Tiga', 'nik' => '3201010101900003', 'phone' => '081234567893'],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.pax_count', 3)
            ->assertJsonPath('data.amount', 1500000)
            ->assertJsonCount(3, 'data.passengers');

        $registration = TripRegistration::firstOrFail();
        $this->assertSame(3, $registration->pax_count);
        $this->assertSame('1500000.00', $registration->amount);
        $this->assertCount(3, $registration->passengerList());
        $this->assertSame(2, app(TripService::class)->getAvailableSlots($trip));
    }

    public function test_order_is_rejected_when_remaining_slots_are_not_enough(): void
    {
        $trip = $this->trip(['quota' => 2]);
        Sanctum::actingAs($this->user());

        $this->postJson('/api/registrations', $this->payload($trip, 3, [
            ['name' => 'Peserta Dua', 'nik' => '3201010101900002', 'phone' => '081234567892'],
            ['name' => 'Peserta Tiga', 'nik' => '3201010101900003', 'phone' => '081234567893'],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('trip_package_id');

        $this->assertSame(0, TripRegistration::count());
    }

    public function test_invalid_nik_structure_is_rejected(): void
    {
        $user = $this->user('nik-invalid@test.com');
        $trip = $this->trip();
        Sanctum::actingAs($user);

        $payload = $this->payload($trip);
        $payload['nik'] = '3201234567890001';

        $this->postJson('/api/registrations', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nik']);
    }

    public function test_duplicate_nik_inside_one_order_is_rejected(): void
    {
        $trip = $this->trip();
        Sanctum::actingAs($this->user());

        $this->postJson('/api/registrations', $this->payload($trip, 2, [
            ['name' => 'Peserta Dua', 'nik' => '3201010101900001', 'phone' => '081234567892'],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nik');

        $this->assertSame(0, TripRegistration::count());
    }

    public function test_cancelling_multi_pax_order_returns_all_slots(): void
    {
        $user = $this->user();
        $trip = $this->trip();

        $registration = app(RegistrationService::class)
            ->createRegistration($user, $this->payload($trip, 3, [
                ['name' => 'Peserta Dua', 'nik' => '3201010101900002', 'phone' => '081234567892'],
                ['name' => 'Peserta Tiga', 'nik' => '3201010101900003', 'phone' => '081234567893'],
            ]));

        $this->assertSame(2, app(TripService::class)->getAvailableSlots($trip));

        app(RegistrationService::class)->cancelRegistration($registration, $user->id);

        $this->assertSame('dibatalkan', $registration->fresh()->status);
        $this->assertSame(5, app(TripService::class)->getAvailableSlots($trip));
    }

    public function test_web_register_form_offers_pax_selector(): void
    {
        $trip = $this->trip();
        $user = $this->user('web-pax@test.com');

        $this->actingAs($user)
            ->get(route('user.trip.register', $trip->slug))
            ->assertOk()
            ->assertSee('Jumlah peserta')
            ->assertSee('Peserta 1 (utama)');
    }

    public function test_manifest_lists_every_passenger_in_the_order(): void
    {
        $trip = $this->trip();
        $admin = User::where('role', 'admin')->firstOrFail();
        $registration = app(RegistrationService::class)
            ->createRegistration($this->user('manifest-pax@test.com'), $this->payload($trip, 2, [
                ['name' => 'Penumpang Kedua', 'nik' => '3201010101900002', 'phone' => '081234567892'],
            ]));
        $registration->update(['status' => 'terdaftar', 'paid_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.trips.registrations.print', $trip))
            ->assertOk()
            ->assertSee('Peserta Utama')
            ->assertSee('Penumpang Kedua')
            ->assertSee('(utama)');
    }

    public function test_single_pax_registration_still_defaults_to_one(): void
    {
        $trip = $this->trip();
        Sanctum::actingAs($this->user());

        $this->postJson('/api/registrations', $this->payload($trip, 1))
            ->assertCreated()
            ->assertJsonPath('data.pax_count', 1);

        $this->assertSame(1, TripRegistration::firstOrFail()->pax_count);
        $this->assertSame(4, app(TripService::class)->getAvailableSlots($trip));
    }
}
