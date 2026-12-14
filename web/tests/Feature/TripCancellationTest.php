<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripCancellationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'cancel-admin@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function trip(User $admin, array $overrides = []): TripPackage
    {
        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung-'.uniqid()]);

        return TripPackage::create(array_merge([
            'category_id' => $category->id,
            'title' => 'Trip Batal',
            'slug' => 'trip-batal-'.uniqid(),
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

    private function registration(TripPackage $trip, User $user, array $overrides = []): TripRegistration
    {
        static $counter = 0;
        $counter++;

        return TripRegistration::create(array_merge([
            'registration_code' => 'OT-CANCEL-'.$counter,
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta '.$counter,
            'nik' => '320101010190'.str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
            'phone' => '08123456789'.$counter,
            'emergency_name' => 'Darurat',
            'emergency_phone' => '081234567890',
            'amount' => 500000,
            'status' => 'terdaftar',
            'paid_at' => now(),
            'expires_at' => now()->addHour(),
        ], $overrides));
    }

    private function user(string $email = 'cancel-user@test.com'): User
    {
        return User::create([
            'name' => 'Peserta',
            'email' => $email,
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    public function test_cancelling_trip_marks_paid_participants_for_refund_and_closes_pending_ones(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);
        $user = $this->user();

        $paid = $this->registration($trip, $user);
        $pending = $this->registration($trip, $user, [
            'registration_code' => 'OT-CANCEL-PENDING',
            'status' => 'menunggu_bayar',
            'paid_at' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.trips.status', $trip), ['status' => 'dibatalkan'])
            ->assertRedirect();

        $this->assertSame('dibatalkan', $trip->fresh()->status);
        $this->assertSame('dibatalkan', $paid->fresh()->status);
        $this->assertSame('perlu_refund', $paid->fresh()->refund_status);
        $this->assertSame('dibatalkan', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->refund_status);
    }

    public function test_manifest_no_longer_lists_participants_of_cancelled_trip(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);
        $paid = $this->registration($trip, $this->user());

        $this->actingAs($admin)
            ->post(route('admin.trips.status', $trip), ['status' => 'dibatalkan']);

        $this->actingAs($admin)
            ->get(route('admin.trips.registrations.print', $trip))
            ->assertOk()
            ->assertSee('TRIP INI SUDAH DIBATALKAN')
            ->assertDontSee($paid->participant_name);
    }

    public function test_late_settlement_on_cancelled_trip_is_marked_for_refund(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);
        $registration = $this->registration($trip, $this->user(), [
            'status' => 'dibatalkan',
            'paid_at' => null,
        ]);

        $trip->update(['status' => 'dibatalkan']);

        $transaction = Transaction::create([
            'trip_registration_id' => $registration->id,
            'midtrans_order_id' => 'OT-CANCEL-LATE-1',
            'gross_amount' => 500000,
            'status' => 'pending',
        ]);

        $service = app(PaymentService::class);
        $method = new \ReflectionMethod($service, 'processStatusUpdate');
        $method->setAccessible(true);
        $method->invoke($service, $registration->fresh(), $transaction, 'settlement', 'accept', 'qris');

        $registration->refresh();

        $this->assertSame('dibatalkan', $registration->status);
        $this->assertSame('perlu_refund', $registration->refund_status);
        $this->assertNotNull($registration->paid_at);
    }

    public function test_trip_with_registration_history_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);
        $this->registration($trip, $this->user(), [
            'status' => 'dibatalkan',
            'paid_at' => null,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.trips.destroy', $trip))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('trip_packages', ['id' => $trip->id]);
    }

    public function test_trip_without_registrations_can_still_be_deleted(): void
    {
        $admin = $this->admin();
        $trip = $this->trip($admin);

        $this->actingAs($admin)
            ->delete(route('admin.trips.destroy', $trip))
            ->assertRedirect(route('admin.trips.index'));

        $this->assertDatabaseMissing('trip_packages', ['id' => $trip->id]);
    }
}
