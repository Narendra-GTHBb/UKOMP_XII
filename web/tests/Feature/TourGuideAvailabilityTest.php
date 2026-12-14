<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TourGuide;
use App\Models\TripPackage;
use App\Models\User;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourGuideAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'guide-admin@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Gunung', 'slug' => 'gunung']);
    }

    private function guide(array $overrides = []): TourGuide
    {
        return TourGuide::create(array_merge([
            'name' => 'Bambang',
            'phone' => '081234567890',
            'specialist_area' => 'Bromo',
            'status' => 'tersedia',
            'license_number' => 'HPI-001',
        ], $overrides));
    }

    private function payload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Baru',
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'departure_time' => '19:00',
            'return_date' => now()->addDays(11)->toDateString(),
            'return_time' => '13:00',
            'price' => 500000,
            'quota' => 10,
            'is_published' => 1,
        ], $overrides);
    }

    public function test_guide_with_overlapping_schedule_is_rejected(): void
    {
        $admin = $this->admin();
        $category = $this->category();
        $guide = $this->guide();

        TripPackage::create(array_merge($this->payload($category, [
            'title' => 'Trip Lama',
            'slug' => 'trip-lama',
        ]), [
            'tour_guide_id' => $guide->id,
            'status' => 'dibuka',
            'created_by' => $admin->id,
        ]));

        $this->actingAs($admin)
            ->post('/admin/trips', $this->payload($category, [
                'title' => 'Trip Bentrok',
                'tour_guide_id' => $guide->id,
            ]))
            ->assertSessionHasErrors('tour_guide_id');

        $this->assertDatabaseMissing('trip_packages', ['title' => 'Trip Bentrok']);
    }

    public function test_guide_on_leave_is_rejected(): void
    {
        $admin = $this->admin();
        $guide = $this->guide(['status' => 'cuti_nonaktif']);

        $this->actingAs($admin)
            ->post('/admin/trips', $this->payload($this->category(), [
                'tour_guide_id' => $guide->id,
            ]))
            ->assertSessionHasErrors('tour_guide_id');
    }

    public function test_available_guide_is_accepted_and_pic_follows_guide_data(): void
    {
        $admin = $this->admin();
        $guide = $this->guide();

        $this->actingAs($admin)
            ->post('/admin/trips', $this->payload($this->category(), [
                'title' => 'Trip Aman',
                'tour_guide_id' => $guide->id,
                'pic_name' => 'Nama Manual Salah',
                'pic_phone' => '0000',
            ]))
            ->assertRedirect(route('admin.trips.index'));

        $trip = TripPackage::where('title', 'Trip Aman')->firstOrFail();

        $this->assertSame($guide->id, $trip->tour_guide_id);
        $this->assertSame($guide->name, $trip->pic_name);
        $this->assertSame($guide->phone, $trip->pic_phone);
    }

    public function test_editing_a_trip_does_not_conflict_with_itself(): void
    {
        $admin = $this->admin();
        $category = $this->category();
        $guide = $this->guide();

        $trip = TripPackage::create(array_merge($this->payload($category), [
            'slug' => 'trip-edit-guide',
            'tour_guide_id' => $guide->id,
            'status' => 'dibuka',
            'created_by' => $admin->id,
        ]));

        $this->actingAs($admin)
            ->put("/admin/trips/{$trip->id}", $this->payload($category, [
                'title' => 'Trip Edit Guide',
                'tour_guide_id' => $guide->id,
            ]))
            ->assertRedirect(route('admin.trips.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame($guide->id, $trip->fresh()->tour_guide_id);
    }

    public function test_guide_status_syncs_with_ongoing_and_finished_trips(): void
    {
        $admin = $this->admin();
        $guide = $this->guide();

        $trip = TripPackage::create(array_merge($this->payload($this->category(), [
            'departure_date' => now()->subDay()->toDateString(),
            'departure_time' => '00:00',
            'return_date' => now()->addDay()->toDateString(),
            'return_time' => '23:59',
        ]), [
            'slug' => 'trip-berlangsung-guide',
            'tour_guide_id' => $guide->id,
            'status' => 'dibuka',
            'created_by' => $admin->id,
        ]));

        app(TripService::class)->syncTripStatuses();

        $this->assertSame('berlangsung', $trip->fresh()->status);
        $this->assertSame('bertugas', $guide->fresh()->status);

        $trip->update([
            'return_date' => now()->subDay()->toDateString(),
            'return_time' => '12:00',
        ]);

        app(TripService::class)->syncTripStatuses();

        $this->assertSame('selesai', $trip->fresh()->status);
        $this->assertSame('tersedia', $guide->fresh()->status);
    }
}
