<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\User;
use App\Services\RegistrationService;
use App\Services\TripService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TripTimelineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Timeline',
            'email' => 'admin-timeline@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Timeline',
            'slug' => 'timeline',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_timeline_status_uses_exact_departure_and_return_times(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => '10:00:00',
            'return_date' => '2026-12-02',
            'return_time' => '12:00:00',
        ]);

        Carbon::setTestNow('2026-12-01 09:59:59');
        $this->assertSame('akan_berangkat', $trip->timeline_status);
        $this->assertSame('Akan berangkat', $trip->timeline_label);

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->assertSame('berlangsung', $trip->timeline_status);
        $this->assertSame('Sedang berlangsung', $trip->timeline_label);

        Carbon::setTestNow('2026-12-02 11:59:59');
        $this->assertSame('berlangsung', $trip->timeline_status);

        Carbon::setTestNow('2026-12-02 12:00:00');
        $this->assertSame('selesai', $trip->timeline_status);
    }

    public function test_timeline_status_falls_back_to_full_dates_without_times(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => null,
            'return_date' => '2026-12-03',
            'return_time' => null,
        ]);

        Carbon::setTestNow('2026-12-01 00:00:00');
        $this->assertSame('berlangsung', $trip->timeline_status);

        Carbon::setTestNow('2026-12-03 23:59:00');
        $this->assertSame('berlangsung', $trip->timeline_status);

        Carbon::setTestNow('2026-12-04 00:00:00');
        $this->assertSame('selesai', $trip->timeline_status);
    }

    public function test_cancelled_and_completed_business_status_override_timeline(): void
    {
        $cancelled = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'return_date' => '2026-12-03',
            'status' => 'dibatalkan',
        ]);
        $completed = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'return_date' => '2026-12-03',
            'status' => 'selesai',
        ]);

        Carbon::setTestNow('2026-12-02 12:00:00');

        $this->assertSame('dibatalkan', $cancelled->timeline_status);
        $this->assertSame('selesai', $completed->timeline_status);
    }

    public function test_sync_trip_statuses_respects_departure_and_return_times(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => '10:00:00',
            'return_date' => '2026-12-02',
            'return_time' => '12:00:00',
        ]);

        $service = app(TripService::class);

        Carbon::setTestNow('2026-12-01 09:59:59');
        $service->syncTripStatuses();
        $this->assertSame('dibuka', $trip->fresh()->status);

        Carbon::setTestNow('2026-12-01 10:00:00');
        $service->syncTripStatuses();
        $this->assertSame('berlangsung', $trip->fresh()->status);

        Carbon::setTestNow('2026-12-02 12:00:00');
        $service->syncTripStatuses();
        $this->assertSame('selesai', $trip->fresh()->status);
    }

    public function test_admin_can_save_schedule_times_and_invalid_same_day_return_is_rejected(): void
    {
        Carbon::setTestNow('2026-11-29 09:00:00');

        $this->actingAs($this->admin)->post('/admin/trips', [
            'category_id' => $this->category->id,
            'title' => 'Trip Dengan Jam',
            'destination' => 'Labuan Bajo',
            'description' => 'Deskripsi trip',
            'itinerary' => 'Hari 1-2',
            'departure_date' => '2026-12-01',
            'departure_time' => '08:00',
            'return_date' => '2026-12-02',
            'return_time' => '18:00',
            'price' => 500000,
            'quota' => 10,
            'is_published' => 1,
        ])->assertRedirect(route('admin.trips.index'));

        $this->assertDatabaseHas('trip_packages', [
            'title' => 'Trip Dengan Jam',
            'departure_time' => '08:00:00',
            'return_time' => '18:00:00',
        ]);

        $this->actingAs($this->admin)->post('/admin/trips', [
            'category_id' => $this->category->id,
            'title' => 'Trip Jam Terbalik',
            'destination' => 'Labuan Bajo',
            'description' => 'Deskripsi trip',
            'itinerary' => 'Hari 1',
            'departure_date' => '2026-12-01',
            'departure_time' => '10:00',
            'return_date' => '2026-12-01',
            'return_time' => '09:00',
            'price' => 500000,
            'quota' => 10,
            'is_published' => 1,
        ])->assertSessionHasErrors('return_time');

        $this->assertDatabaseMissing('trip_packages', ['title' => 'Trip Jam Terbalik']);
    }

    public function test_registration_is_rejected_at_or_after_departure_time(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => '08:00:00',
            'return_date' => '2026-12-02',
            'return_time' => '18:00:00',
        ]);

        Carbon::setTestNow('2026-12-01 08:00:00');

        $user = User::create([
            'name' => 'Peserta',
            'email' => 'peserta-timeline@test.com',
            'role' => 'user',
            'is_active' => true,
        ]);

        try {
            app(RegistrationService::class)->createRegistration($user, [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Timeline',
                'nik' => '3201010101901234',
                'phone' => '081234567890',
                'emergency_name' => 'Kontak Darurat',
                'emergency_phone' => '081234567891',
            ]);
            $this->fail('Pendaftaran seharusnya ditolak setelah waktu berangkat.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('trip_package_id', $exception->errors());
        }

        $this->assertDatabaseCount('trip_registrations', 0);
    }

    public function test_open_scope_drops_trip_at_departure_time(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => '10:00:00',
            'return_date' => '2026-12-02',
            'return_time' => '12:00:00',
        ]);

        Carbon::setTestNow('2026-12-01 09:59:59');
        $this->assertTrue(TripPackage::open()->whereKey($trip->id)->exists());

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->assertFalse(TripPackage::open()->whereKey($trip->id)->exists());
    }

    public function test_api_and_public_page_expose_timeline_fields(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => '2026-12-01',
            'departure_time' => '08:00:00',
            'return_date' => '2026-12-02',
            'return_time' => '18:00:00',
        ]);

        Carbon::setTestNow('2026-11-29 09:00:00');

        $this->getJson("/api/trips/{$trip->id}")
            ->assertOk()
            ->assertJsonPath('data.departure_time', '08:00:00')
            ->assertJsonPath('data.return_time', '18:00:00')
            ->assertJsonPath('data.timeline_status', 'akan_berangkat')
            ->assertJsonPath('data.timeline_label', 'Akan berangkat');

        $this->get("/trips/{$trip->slug}")
            ->assertOk()
            ->assertSee('Akan berangkat')
            ->assertSee('Pukul 08:00');
    }

    public function test_admin_cannot_move_an_existing_trip_to_the_past(): void
    {
        $trip = $this->makeTrip([
            'departure_date' => now()->addDays(7)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.trips.update', $trip), [
                'category_id' => $this->category->id,
                'title' => $trip->title,
                'destination' => $trip->destination,
                'description' => $trip->description,
                'itinerary' => $trip->itinerary,
                'departure_date' => now()->subDay()->toDateString(),
                'return_date' => now()->addDays(2)->toDateString(),
                'price' => 500000,
                'quota' => 10,
            ])
            ->assertSessionHasErrors('departure_date');
    }

    public function test_trip_price_must_be_positive(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.trips.store'), [
                'category_id' => $this->category->id,
                'title' => 'Trip Gratis',
                'destination' => 'Bandung',
                'description' => 'Deskripsi',
                'itinerary' => 'Hari 1',
                'departure_date' => now()->addDays(7)->toDateString(),
                'return_date' => now()->addDays(8)->toDateString(),
                'price' => 0,
                'quota' => 10,
            ])
            ->assertSessionHasErrors('price');
    }

    private function makeTrip(array $overrides = []): TripPackage
    {
        return TripPackage::create(array_merge([
            'category_id' => $this->category->id,
            'title' => 'Trip Timeline',
            'slug' => 'trip-timeline-'.Str::lower(Str::random(8)),
            'destination' => 'Labuan Bajo',
            'description' => 'Deskripsi trip timeline',
            'itinerary' => 'Hari 1-2',
            'departure_date' => '2026-12-01',
            'return_date' => '2026-12-02',
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $this->admin->id,
        ], $overrides));
    }
}
