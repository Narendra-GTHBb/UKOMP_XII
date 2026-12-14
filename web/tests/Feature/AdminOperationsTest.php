<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Admin',
            'email' => 'ops-admin-'.uniqid().'@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ], $overrides));
    }

    private function user(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Peserta',
            'email' => 'ops-user-'.uniqid().'@test.com',
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ], $overrides));
    }

    private function trip(User $admin, array $overrides = []): TripPackage
    {
        $category = Category::create(['name' => 'Gunung '.uniqid(), 'slug' => 'gunung-'.uniqid()]);

        return TripPackage::create(array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Ops',
            'slug' => 'trip-ops-'.uniqid(),
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 3,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ], $overrides));
    }

    public function test_admin_can_edit_announcement(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);

        $announcement = $trip->announcements()->create([
            'title' => 'Judul Lama',
            'body' => 'Isi lama',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.trips.announcements.update', [$trip, $announcement]), [
                'title' => 'Judul Baru',
                'body' => 'Isi baru yang sudah diperbaiki.',
            ])
            ->assertRedirect(route('admin.trips.announcements.index', $trip));

        $this->assertDatabaseHas('trip_announcements', [
            'id' => $announcement->id,
            'title' => 'Judul Baru',
            'body' => 'Isi baru yang sudah diperbaiki.',
        ]);
    }

    public function test_announcement_edit_is_scoped_to_its_trip(): void
    {
        $admin = $this->admin();
        $tripA = $this->trip($admin);
        $tripB = $this->trip($admin);
        $announcement = $tripB->announcements()->create([
            'title' => 'Judul',
            'body' => 'Isi',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.trips.announcements.update', [$tripA, $announcement]), [
                'title' => 'Bocor',
                'body' => 'Bocor',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('trip_announcements', ['id' => $announcement->id, 'title' => 'Judul']);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_dinonaktifkan_tidak_bisa_mengubah_admin_lain(): void
    {
        // Sesi admin yang sudah dinonaktifkan langsung diputus middleware
        // account.active, jadi aksinya tidak pernah sampai ke controller.
        $acting = $this->admin(['is_active' => false]);
        $target = $this->admin();

        $this->actingAs($acting)
            ->post(route('admin.users.toggle', $target))
            ->assertRedirect(route('login'));

        $this->assertTrue($target->fresh()->is_active);
        $this->assertGuest();
    }

    public function test_admin_aktif_terakhir_tidak_bisa_dinonaktifkan(): void
    {
        $acting = $this->admin();

        // Satu-satunya admin aktif selain diri sendiri dinonaktifkan lebih dulu.
        $target = $this->admin(['is_active' => true]);
        $target->update(['is_active' => false]);
        $target->update(['is_active' => true]);

        // Nonaktifkan semua admin lain, lalu coba nonaktifkan diri sendiri.
        User::where('role', 'admin')->where('id', '!=', $acting->id)->update(['is_active' => false]);

        $this->actingAs($acting)
            ->post(route('admin.users.toggle', $acting))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($acting->fresh()->is_active);
    }

    public function test_category_slug_stays_unique_for_similar_names(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Gunung Bromo']);
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Gunung-Bromo']);

        $this->assertDatabaseHas('categories', ['slug' => 'gunung-bromo']);
        $this->assertDatabaseHas('categories', ['slug' => 'gunung-bromo-2']);
    }

    public function test_admin_can_create_manual_participant(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);

        $this->actingAs($admin)
            ->post(route('admin.registrations.store'), [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Offline',
                'nik' => '3201010101900001',
                'phone' => '081234567890',
                'emergency_name' => 'Keluarga',
                'emergency_phone' => '081234567891',
                'amount' => 450000,
                'status' => 'terdaftar',
            ])
            ->assertRedirect(route('admin.trips.registrations', $trip));

        $registration = TripRegistration::where('trip_package_id', $trip->id)->firstOrFail();

        $this->assertSame('Peserta Offline', $registration->participant_name);
        $this->assertSame('3201010101900001', $registration->nik);
        $this->assertSame('terdaftar', $registration->status);
        $this->assertNotNull($registration->paid_at);
        $this->assertSame('450000.00', $registration->amount);

        $offlineUser = $registration->user;
        $this->assertFalse($offlineUser->is_active);
        $this->assertStringEndsWith('@offline.tripwise.local', $offlineUser->email);

        $this->actingAs($admin)
            ->get(route('admin.trips.registrations.print', $trip))
            ->assertOk()
            ->assertSee('Peserta Offline');
    }

    public function test_manual_participant_is_rejected_when_quota_is_full(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin, ['quota' => 1]);

        TripRegistration::create([
            'registration_code' => 'OT-OPS-FULL',
            'user_id' => $this->user()->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Sudah Ada',
            'nik' => '3201010101900002',
            'phone' => '081234567892',
            'emergency_name' => 'Darurat',
            'emergency_phone' => '081234567893',
            'amount' => 500000,
            'status' => 'terdaftar',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.registrations.store'), [
                'trip_package_id' => $trip->id,
                'participant_name' => 'Peserta Baru',
                'nik' => '3201010101900003',
                'phone' => '081234567894',
                'emergency_name' => 'Darurat',
                'emergency_phone' => '081234567895',
                'amount' => 500000,
                'status' => 'terdaftar',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(1, $trip->registrations()->count());
    }

    public function test_admin_can_edit_manual_participant(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);
        $registration = TripRegistration::create([
            'registration_code' => 'OT-OPS-EDIT',
            'user_id' => $this->user()->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Nama Lama',
            'nik' => '3201010101900004',
            'phone' => '081234567896',
            'emergency_name' => 'Darurat',
            'emergency_phone' => '081234567897',
            'amount' => 500000,
            'status' => 'menunggu_bayar',
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.registrations.edit', $registration))
            ->assertOk()
            ->assertSee('Nama Lama');

        $this->actingAs($admin)
            ->put(route('admin.registrations.update', $registration), [
                'participant_name' => 'Nama Baru',
                'nik' => '3201010101900004',
                'phone' => '081234567896',
                'emergency_name' => 'Keluarga',
                'emergency_phone' => '081234567897',
                'amount' => 525000,
                'status' => 'terdaftar',
            ])
            ->assertRedirect(route('admin.registrations.show', $registration));

        $registration->refresh();
        $this->assertSame('Nama Baru', $registration->participant_name);
        $this->assertSame('525000.00', $registration->amount);
        $this->assertSame('terdaftar', $registration->status);
        $this->assertNotNull($registration->paid_at);
    }

    public function test_manual_participant_create_page_renders(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);

        $this->actingAs($admin)
            ->get(route('admin.registrations.create', ['trip_id' => $trip->id]))
            ->assertOk()
            ->assertSee('Tambah Peserta Manual')
            ->assertSee($trip->title);
    }

    public function test_sql_demo_page_renders_for_admin(): void
    {
        $admin = $this->admin();
        $this->trip($admin);

        $this->actingAs($admin)
            ->get(route('admin.sql-demo.index'))
            ->assertOk()
            ->assertSee('Demonstrasi Function')
            ->assertSee('sp_ringkasan_trip');
    }
}
