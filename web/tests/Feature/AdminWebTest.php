<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $resLogin = $this->post('/admin/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ]);

        $resLogin->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $resDashboard = $this->get('/admin/dashboard');
        $resDashboard->assertStatus(200)
            ->assertSee('Dashboard Utama');
    }

    public function test_user_cannot_access_admin_panel(): void
    {
        $user = User::create([
            'name' => 'Peserta',
            'email' => 'user@test.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $res = $this->actingAs($user)->get('/admin/dashboard');
        $res->assertStatus(403);
    }

    public function test_admin_can_crud_trip_and_print_manifest(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Gunung',
            'slug' => 'gunung',
        ]);

        // Buat trip via admin controller
        $resStore = $this->actingAs($admin)->post('/admin/trips', [
            'category_id' => $category->id,
            'title' => 'Trip Rinjani 4D3N',
            'destination' => 'Lombok, NTB',
            'description' => 'Pendakian Rinjani',
            'itinerary' => 'Hari 1-4',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(14)->toDateString(),
            'price' => 1500000,
            'quota' => 10,
            'meeting_point' => 'Bandara Lombok',
            'is_published' => 1,
        ]);

        $resStore->assertRedirect(route('admin.trips.index'));
        $this->assertDatabaseHas('trip_packages', ['title' => 'Trip Rinjani 4D3N']);

        $trip = TripPackage::where('title', 'Trip Rinjani 4D3N')->first();

        // Daftarkan satu peserta lunas
        $user = User::create([
            'name' => 'Ahmad',
            'email' => 'ahmad@test.com',
            'role' => 'user',
        ]);

        TripRegistration::create([
            'registration_code' => 'OT-20261022-0001',
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Ahmad Zaki',
            'nik' => '3201010101909999',
            'phone' => '0812333444',
            'emergency_name' => 'Bapak Zaki',
            'emergency_phone' => '0812333445',
            'amount' => 1500000,
            'status' => 'terdaftar',
            'paid_at' => now(),
        ]);

        // Buka halaman cetak manifest
        $resPrint = $this->actingAs($admin)->get("/admin/trips/{$trip->id}/registrations/print");
        $resPrint->assertStatus(200)
            ->assertSee('Ahmad Zaki')
            ->assertSee('3201010101909999')
            ->assertSee('Manifest Peserta Perjalanan Open Trip');
    }

    public function test_admin_dashboard_counts_only_paid_pax_and_shows_pending_as_held(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin_quota@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Gunung',
            'slug' => 'gunung',
        ]);

        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Quota Test',
            'slug' => 'trip-quota-test',
            'destination' => 'Lombok',
            'description' => 'Tes perhitungan kuota',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(12)->toDateString(),
            'price' => 1000000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $user = User::create([
            'name' => 'Peserta',
            'email' => 'peserta_quota@test.com',
            'role' => 'user',
        ]);

        $baseRegistration = [
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta',
            'nik' => '3201010101909999',
            'phone' => '0812333444',
            'emergency_name' => 'Keluarga',
            'emergency_phone' => '0812333445',
            'amount' => 1000000,
        ];

        TripRegistration::create($baseRegistration + [
            'registration_code' => 'OT-QUOTA-PAID',
            'status' => 'terdaftar',
            'paid_at' => now(),
        ]);

        TripRegistration::create($baseRegistration + [
            'registration_code' => 'OT-QUOTA-PENDING',
            'status' => 'menunggu_bayar',
            'expires_at' => now()->addHour(),
        ]);

        TripRegistration::create($baseRegistration + [
            'registration_code' => 'OT-QUOTA-EXPIRED',
            'status' => 'menunggu_bayar',
            'expires_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewHas('topTrip', function (TripPackage $topTrip) {
            return $topTrip->booked_slots === 1
                && $topTrip->held_slots === 1
                && $topTrip->available_slots === 8;
        });

        $index = $this->actingAs($admin)->get('/admin/trips');
        $index->assertOk()
            ->assertSee('1 pax terisi')
            ->assertSee('1 slot ditahan');
    }

    public function test_admin_can_open_new_batch_from_existing_trip(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_batch@test.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Pantai',
            'slug' => 'pantai',
        ]);

        $originalTrip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Open Trip Derawan',
            'slug' => 'open-trip-derawan-abcde',
            'destination' => 'Berau, Kalimantan Timur',
            'description' => 'Snorkeling dan melihat ubur-ubur tanpa sengat',
            'itinerary' => 'Hari 1-3 keliling pulau',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
            'price' => 2000000,
            'quota' => 12,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        // 1. Akses form buka batch baru
        $resForm = $this->actingAs($admin)->get("/admin/trips/{$originalTrip->id}/duplicate");
        $resForm->assertStatus(200)
            ->assertSee('Open Trip Derawan - Batch 2')
            ->assertSee('Buka Gelombang / Batch Baru');

        // 2. Submit pembuatan batch baru
        $newDep = now()->addDays(15)->toDateString();
        $newRet = now()->addDays(18)->toDateString();

        $resStore = $this->actingAs($admin)->post("/admin/trips/{$originalTrip->id}/duplicate", [
            'category_id' => $category->id,
            'title' => 'Open Trip Derawan - Batch 2',
            'destination' => 'Berau, Kalimantan Timur',
            'description' => 'Snorkeling dan melihat ubur-ubur tanpa sengat',
            'itinerary' => 'Hari 1-3 keliling pulau',
            'departure_date' => $newDep,
            'return_date' => $newRet,
            'price' => 2000000,
            'quota' => 12,
            'is_published' => 1,
        ]);

        $resStore->assertRedirect(route('admin.trips.index'));
        $this->assertDatabaseHas('trip_packages', [
            'title' => 'Open Trip Derawan - Batch 2',
        ]);
    }
}
