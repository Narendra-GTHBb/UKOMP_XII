<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripImage;
use App\Models\TripPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TripGalleryTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /**
     * File gambar kecil tanpa butuh ekstensi GD di mesin pengujian.
     */
    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::TINY_PNG));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'gallery-admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function category(): Category
    {
        return Category::create([
            'name' => 'Gunung',
            'slug' => 'gunung',
        ]);
    }

    private function tripPayload(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'title' => 'Trip Galeri Bromo',
            'destination' => 'Bromo, Jawa Timur',
            'description' => 'Trip uji galeri',
            'itinerary' => "Hari 1: Berangkat\nHari 2: Sunrise",
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'is_published' => 1,
        ];
    }

    private function makeTrip(User $admin, Category $category, array $overrides = []): TripPackage
    {
        return TripPackage::create(array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Galeri Existing',
            'slug' => 'trip-galeri-existing',
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(7)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
            'price' => 400000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ], $overrides));
    }

    public function test_admin_can_upload_multiple_gallery_images_on_create(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/trips', $this->tripPayload($this->category()) + [
            'gallery' => [
                $this->fakeImage('galeri-1.png'),
                $this->fakeImage('galeri-2.png'),
            ],
        ]);

        $response->assertRedirect(route('admin.trips.index'));

        $trip = TripPackage::where('title', 'Trip Galeri Bromo')->firstOrFail();

        $this->assertSame(2, $trip->images()->count());
        $this->assertSame([1, 2], $trip->images()->pluck('sort_order')->all());

        foreach ($trip->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_admin_can_add_and_delete_one_gallery_image(): void
    {
        $admin = $this->admin();
        $trip = $this->makeTrip($admin, $this->category());

        $existingPath = $this->fakeImage('lama.png')->store('trips/gallery', 'public');
        $existing = $trip->images()->create(['path' => $existingPath, 'sort_order' => 1]);

        $this->actingAs($admin)
            ->post(route('admin.trips.images.store', $trip), [
                'gallery' => [$this->fakeImage('baru.png')],
            ])
            ->assertRedirect();

        $this->assertSame(2, $trip->images()->count());

        $this->actingAs($admin)
            ->delete(route('admin.trips.images.destroy', [$trip, $existing]))
            ->assertRedirect();

        $this->assertDatabaseMissing('trip_images', ['id' => $existing->id]);
        Storage::disk('public')->assertMissing($existingPath);
        $this->assertSame(1, $trip->images()->count());
    }

    public function test_gallery_is_copied_when_duplicating_a_trip(): void
    {
        $admin = $this->admin();
        $category = $this->category();
        $original = $this->makeTrip($admin, $category);

        $path = $this->fakeImage('shared.png')->store('trips/gallery', 'public');
        $original->images()->create(['path' => $path, 'sort_order' => 1]);

        $newDate = now()->addDays(20)->toDateString();
        $newReturn = now()->addDays(21)->toDateString();

        $this->actingAs($admin)
            ->post(route('admin.trips.duplicate.store', $original), [
                'category_id' => $category->id,
                'title' => 'Trip Galeri Existing - Batch 2',
                'destination' => 'Bromo',
                'description' => 'Deskripsi batch baru',
                'itinerary' => 'Hari 1',
                'departure_date' => $newDate,
                'return_date' => $newReturn,
                'price' => 450000,
                'quota' => 10,
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.trips.index'));

        $copy = TripPackage::where('title', 'Trip Galeri Existing - Batch 2')->firstOrFail();

        $this->assertSame(1, $copy->images()->count());
        $this->assertSame($path, $copy->images()->first()->path);
        $this->assertSame(1, $original->images()->count());
    }

    public function test_api_trip_detail_returns_gallery_urls(): void
    {
        $admin = $this->admin();
        $trip = $this->makeTrip($admin, $this->category(), [
            'slug' => 'trip-galeri-api',
            'is_published' => true,
        ]);

        $path = $this->fakeImage('api.png')->store('trips/gallery', 'public');
        $trip->images()->create(['path' => $path, 'sort_order' => 1]);

        $response = $this->getJson('/api/trips/'.$trip->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data.images');

        $this->assertStringEndsWith('/storage/'.$path, $response->json('data.images.0.url'));
    }

    public function test_gallery_limit_of_six_images_is_enforced(): void
    {
        $admin = $this->admin();
        $trip = $this->makeTrip($admin, $this->category());

        foreach (range(1, 6) as $index) {
            $trip->images()->create([
                'path' => 'trips/gallery/seed-'.$index.'.jpg',
                'sort_order' => $index,
            ]);
        }

        $this->actingAs($admin)
            ->post(route('admin.trips.images.store', $trip), [
                'gallery' => [$this->fakeImage('lebih.png')],
            ])
            ->assertSessionHasErrors('gallery');

        $this->assertSame(6, $trip->images()->count());
    }

    public function test_non_admin_cannot_upload_gallery_images(): void
    {
        $admin = $this->admin();
        $trip = $this->makeTrip($admin, $this->category());

        $user = User::create([
            'name' => 'Peserta',
            'email' => 'gallery-user@test.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('admin.trips.images.store', $trip), [
                'gallery' => [$this->fakeImage('nakal.png')],
            ])
            ->assertForbidden();

        $this->assertSame(0, TripImage::count());
    }
}
