<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\PaymentService;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Aksi massal "Cek Status Pembayaran" (sinkronisasi manual ke Midtrans).
 *
 * Dipakai saat webhook tidak bisa menjangkau server lokal, sehingga admin
 * tetap bisa merekonsiliasi pembayaran.
 */
class AdminBulkSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $participant;

    private TripPackage $trip;

    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Sync',
            'email' => 'admin.sync@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->participant = User::create([
            'name' => 'Peserta Sync',
            'email' => 'peserta.sync@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $this->trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Sync Pembayaran',
            'slug' => 'trip-sync-pembayaran',
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $this->admin->id,
        ]);
    }

    private function registration(string $status = 'menunggu_bayar'): TripRegistration
    {
        $this->counter++;

        return TripRegistration::create([
            'registration_code' => 'OT-SYNC-'.str_pad((string) $this->counter, 4, '0', STR_PAD_LEFT),
            'user_id' => $this->participant->id,
            'trip_package_id' => $this->trip->id,
            'participant_name' => 'Peserta Sync '.$this->counter,
            'nik' => '320101010190000'.$this->counter,
            'phone' => '08123456780'.$this->counter,
            'emergency_name' => 'Kontak '.$this->counter,
            'emergency_phone' => '08112233445'.$this->counter,
            'amount' => 500000,
            'pax_count' => 1,
            'status' => $status,
            'expires_at' => $status === 'menunggu_bayar' ? now()->addHour() : null,
            'paid_at' => $status === 'terdaftar' ? now() : null,
        ]);
    }

    /**
     * PaymentService palsu: menandai pendaftaran lunas tanpa memanggil Midtrans.
     */
    private function bindFakePaymentService(bool $markPaid = true): object
    {
        $fake = new class(app(TripService::class), app(ActivityLogService::class)) extends PaymentService
        {
            public bool $markPaid = true;

            /** @var array<int, int> */
            public array $syncedIds = [];

            public function syncStatus(TripRegistration $registration): array
            {
                $this->syncedIds[] = $registration->id;

                if ($this->markPaid) {
                    $registration->update(['status' => 'terdaftar', 'paid_at' => now()]);
                }

                return ['status' => $registration->status, 'message' => 'ok'];
            }
        };

        $fake->markPaid = $markPaid;
        $this->app->instance(PaymentService::class, $fake);

        return $fake;
    }

    public function test_bulk_sync_marks_pending_registrations_as_paid(): void
    {
        $pendingA = $this->registration();
        $pendingB = $this->registration();
        $fake = $this->bindFakePaymentService();

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => [$pendingA->id, $pendingB->id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('terdaftar', $pendingA->refresh()->status);
        $this->assertSame('terdaftar', $pendingB->refresh()->status);
        $this->assertEqualsCanonicalizing([$pendingA->id, $pendingB->id], $fake->syncedIds);
    }

    public function test_bulk_sync_records_activity_log(): void
    {
        $pending = $this->registration();
        $this->bindFakePaymentService();

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => [$pending->id]])
            ->assertRedirect();

        $log = ActivityLog::where('action', 'registration.paid')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertStringContainsString('dikonfirmasi lunas', $log->description);
    }

    public function test_bulk_sync_ignores_already_paid_registrations(): void
    {
        $paid = $this->registration('terdaftar');
        $fake = $this->bindFakePaymentService();

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => [$paid->id]])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame([], $fake->syncedIds);
    }

    public function test_bulk_sync_warns_when_still_waiting(): void
    {
        $pending = $this->registration();
        $this->bindFakePaymentService(markPaid: false);

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => [$pending->id]])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('menunggu_bayar', $pending->refresh()->status);
    }

    public function test_bulk_sync_requires_ids(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => []])
            ->assertSessionHasErrors('ids');
    }

    public function test_bulk_sync_is_admin_only(): void
    {
        $pending = $this->registration();
        $this->bindFakePaymentService();

        $this->actingAs($this->participant)
            ->post(route('admin.registrations.bulk-sync'), ['ids' => [$pending->id]])
            ->assertStatus(403);

        $this->assertSame('menunggu_bayar', $pending->refresh()->status);
    }

    public function test_bulk_bar_shows_sync_button_for_admin(): void
    {
        $this->registration();

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index'))
            ->assertStatus(200)
            ->assertSee('Cek Status Pembayaran')
            ->assertSee(route('admin.registrations.bulk-sync'), false);
    }
}
