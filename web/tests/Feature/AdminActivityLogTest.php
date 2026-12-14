<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Audit trail: aksi admin penting harus tercatat di tabel activity_logs
 * dan bisa dibaca dari halaman /admin/activity.
 */
class AdminActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Audit',
            'email' => 'admin.audit@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function trip(array $overrides = []): TripPackage
    {
        $category = Category::firstOrCreate(['slug' => 'gunung'], ['name' => 'Gunung']);

        return TripPackage::create(array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Uji Audit',
            'slug' => 'trip-uji-audit',
            'destination' => 'Bromo',
            'description' => 'Deskripsi trip uji',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
        ], $overrides));
    }

    public function test_admin_login_is_recorded(): void
    {
        $admin = $this->admin();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.login',
        ]);
    }

    public function test_failed_admin_login_is_not_recorded(): void
    {
        $admin = $this->admin();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'PasswordSalah999!',
        ]);

        $this->assertSame(0, ActivityLog::where('action', 'admin.login')->count());
    }

    public function test_category_and_trip_actions_are_recorded(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post(route('admin.categories.store'), ['name' => 'Pantai'])->assertRedirect();
        $category = Category::where('name', 'Pantai')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'category.created',
            'user_id' => $admin->id,
        ]);

        $this->put(route('admin.categories.update', $category), ['name' => 'Pantai Eksotis'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'category.updated']);

        $this->post(route('admin.trips.store'), [
            'category_id' => $category->id,
            'title' => 'Trip Audit Baru',
            'destination' => 'Karimunjawa',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(12)->toDateString(),
            'price' => 900000,
            'quota' => 8,
            'meeting_point' => 'Pelabuhan Jepara',
            'is_published' => 1,
        ])->assertRedirect(route('admin.trips.index'));

        $trip = TripPackage::where('title', 'Trip Audit Baru')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', ['action' => 'trip.created']);
        $this->assertSame(0, ActivityLog::where('action', 'trip.status_changed')->count());

        $this->post(route('admin.trips.status', $trip), ['status' => 'berlangsung'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'trip.status_changed']);
    }

    public function test_refund_and_account_status_actions_are_recorded(): void
    {
        $admin = $this->admin();
        $user = User::create([
            'name' => 'Peserta Audit',
            'email' => 'peserta.audit@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $trip = $this->trip(['created_by' => $admin->id]);
        $registration = TripRegistration::create([
            'registration_code' => 'OT-TEST-0001',
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta Audit',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Bapak Audit',
            'emergency_phone' => '081122334455',
            'amount' => 500000,
            'status' => 'terdaftar',
            'paid_at' => now(),
            'refund_status' => 'perlu_refund',
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.registrations.refund', $registration))->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'registration.refunded',
            'trip_registration_id' => $registration->id,
        ]);

        $this->post(route('admin.users.toggle', $user))->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.status_toggled']);

        $this->assertFalse($user->refresh()->is_active);
    }

    public function test_activity_page_lists_logs_with_filters(): void
    {
        $admin = $this->admin();

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'trip.created',
            'description' => 'Trip "Bromo Sunrise" dibuat.',
            'created_at' => now(),
        ]);
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'guide.created',
            'description' => 'Tour guide "Wahyu" ditambahkan.',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity.index'))
            ->assertStatus(200)
            ->assertSee('Jejak Aktivitas')
            ->assertSee('Bromo Sunrise')
            ->assertSee('Wahyu');

        // Filter per jenis aksi
        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['action' => 'trip.created']))
            ->assertStatus(200)
            ->assertSee('Bromo Sunrise')
            ->assertDontSee('Wahyu');

        // Pencarian teks
        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['search' => 'Wahyu']))
            ->assertStatus(200)
            ->assertSee('Wahyu')
            ->assertDontSee('Bromo Sunrise');
    }

    public function test_activity_page_is_admin_only(): void
    {
        $user = User::create([
            'name' => 'Peserta Biasa',
            'email' => 'peserta.biasa@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('admin.activity.index'))->assertStatus(403);
    }

    public function test_guest_is_redirected_from_activity_page(): void
    {
        $this->get(route('admin.activity.index'))->assertRedirect(route('login'));
    }

    public function test_activity_log_write_failure_does_not_break_action(): void
    {
        $admin = $this->admin();

        // Simulasikan kegagalan tulis log: service tidak boleh melempar error.
        $service = new \App\Services\ActivityLogService;
        \Illuminate\Support\Facades\Schema::drop('activity_logs');

        $this->assertNull($service->record('trip.created', 'Uji kegagalan log.', actorId: $admin->id));
    }
}
