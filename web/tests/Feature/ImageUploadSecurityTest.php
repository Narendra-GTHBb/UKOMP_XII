<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * P3: berkas gambar yang diunggah hanya boleh raster.
 *
 * Laravel rule `image` ikut meloloskan SVG. SVG dapat memuat <script>, jadi
 * bila file dibuka langsung di domain yang sama ia menjadi stored XSS.
 */
class ImageUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::create([
            'name' => 'Admin Upload',
            'email' => 'admin.upload@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function payload(array $extra = []): array
    {
        $category = Category::create([
            'name' => 'Upload '.uniqid(),
            'slug' => 'upload-'.uniqid(),
        ]);

        return array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Upload Aman',
            'destination' => 'Yogyakarta',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
        ], $extra);
    }

    public function test_cover_svg_ditolak(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'cover.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($this->admin)
            ->post(route('admin.trips.store'), $this->payload(['cover_image' => $svg]))
            ->assertSessionHasErrors('cover_image');

        $this->assertDatabaseCount('trip_packages', 0);
    }

    public function test_gallery_svg_ditolak(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'galeri.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($this->admin)
            ->post(route('admin.trips.store'), $this->payload(['gallery' => [$svg]]))
            ->assertSessionHasErrors('gallery.0');

        $this->assertDatabaseCount('trip_packages', 0);
    }

    public function test_cover_png_asli_tetap_diterima(): void
    {
        // PNG 1x1 asli (GD tidak terpasang, jadi tidak bisa pakai fake()->image).
        $png = UploadedFile::fake()->createWithContent(
            'cover.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8AAAwAB/wD/AP//AAD+/wAAn5zgAAAAAElFTkSuQmCC')
        );

        $this->actingAs($this->admin)
            ->post(route('admin.trips.store'), $this->payload(['cover_image' => $png]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseCount('trip_packages', 1);

        $trip = \App\Models\TripPackage::first();
        Storage::disk('public')->assertExists($trip->cover_image);
    }

    public function test_ekstensi_selain_gambar_ditolak(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('dokumen.pdf', '%PDF-1.4 contoh');

        $this->actingAs($this->admin)
            ->post(route('admin.trips.store'), $this->payload(['cover_image' => $pdf]))
            ->assertSessionHasErrors('cover_image');

        $this->assertDatabaseCount('trip_packages', 0);
    }
}
