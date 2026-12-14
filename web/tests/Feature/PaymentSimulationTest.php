<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentSimulationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private TripRegistration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'User Simulasi',
            'email' => 'simulasi@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin Simulasi',
            'email' => 'simulasi-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Pantai', 'slug' => 'pantai-simulasi']);

        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Simulasi',
            'slug' => 'trip-simulasi',
            'destination' => 'Bali',
            'description' => 'Trip untuk tes simulasi.',
            'itinerary' => 'Hari 1: tes',
            'departure_date' => now()->addDays(10),
            'return_date' => now()->addDays(12),
            'price' => 300000,
            'quota' => 5,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $this->registration = TripRegistration::create([
            'registration_code' => 'OT-SIM-001',
            'user_id' => $this->user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'User Simulasi',
            'nik' => '3201010101900002',
            'phone' => '081234567892',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081234567893',
            'amount' => 300000,
            'status' => 'menunggu_bayar',
        ]);
    }

    public function test_simulation_button_is_hidden_unless_explicitly_enabled(): void
    {
        config(['payment.simulation_enabled' => false]);

        $this->actingAs($this->user)
            ->get(route('user.bookings.show', $this->registration))
            ->assertOk()
            ->assertDontSee('Simulasi pembayaran lunas');

        config(['payment.simulation_enabled' => true]);

        $this->actingAs($this->user)
            ->get(route('user.bookings.show', $this->registration))
            ->assertOk()
            ->assertSee('Simulasi pembayaran lunas');
    }

    public function test_simulation_is_disabled_by_default_and_changes_nothing(): void
    {
        config(['payment.simulation_enabled' => false]);

        $this->actingAs($this->user)
            ->post(route('user.bookings.simulate-pay', $this->registration))
            ->assertNotFound();

        $this->assertSimulationDidNotRun();
    }

    public function test_production_rejects_simulation_even_when_flag_is_enabled(): void
    {
        config(['payment.simulation_enabled' => true]);
        $this->app['env'] = 'production';

        // Pada production CSRF aktif; matikan hanya untuk menguji gate simulasi.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->actingAs($this->user)
            ->postJson(route('user.bookings.simulate-pay', $this->registration))
            ->assertNotFound();

        $this->assertSimulationDidNotRun();
    }

    public function test_local_simulation_still_works_when_explicitly_enabled(): void
    {
        config(['payment.simulation_enabled' => true]);

        $this->actingAs($this->user)
            ->post(route('user.bookings.simulate-pay', $this->registration))
            ->assertRedirect();

        $this->registration->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertNotNull($this->registration->paid_at);
        $this->assertDatabaseHas('transactions', [
            'trip_registration_id' => $this->registration->id,
            'status' => 'settlement',
        ]);
    }

    public function test_simulation_cannot_touch_another_users_booking(): void
    {
        config(['payment.simulation_enabled' => true]);

        $otherUser = User::create([
            'name' => 'User Lain',
            'email' => 'simulasi-lain@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($otherUser)
            ->post(route('user.bookings.simulate-pay', $this->registration))
            ->assertForbidden();

        $this->assertSimulationDidNotRun();
    }

    private function assertSimulationDidNotRun(): void
    {
        $this->registration->refresh();

        $this->assertSame('menunggu_bayar', $this->registration->status);
        $this->assertNull($this->registration->paid_at);
        $this->assertDatabaseCount('transactions', 0);
    }
}
