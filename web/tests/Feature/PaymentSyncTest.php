<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentSyncTest extends TestCase
{
    use RefreshDatabase;

    private function makeRegistration(): TripRegistration
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'sync-admin@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Peserta',
            'email' => 'sync-user@test.com',
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Sync',
            'slug' => 'trip-sync',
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
        ]);

        return TripRegistration::create([
            'registration_code' => 'OT-SYNC-0001',
            'user_id' => $user->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Darurat',
            'emergency_phone' => '081234567891',
            'amount' => 500000,
            'status' => 'menunggu_bayar',
            'expires_at' => now()->addHour(),
        ]);
    }

    public function test_sync_checks_older_pending_transactions_not_only_the_latest(): void
    {
        $registration = $this->makeRegistration();

        // Percobaan bayar pertama (lebih lama) ternyata yang dibayar pengguna.
        Transaction::create([
            'trip_registration_id' => $registration->id,
            'midtrans_order_id' => 'OT-SYNC-0001-111',
            'snap_token' => 'token-lama',
            'gross_amount' => 500000,
            'status' => 'pending',
        ]);

        // Percobaan bayar terakhir (lebih baru) masih pending.
        Transaction::create([
            'trip_registration_id' => $registration->id,
            'midtrans_order_id' => 'OT-SYNC-0001-222',
            'snap_token' => 'token-baru',
            'gross_amount' => 500000,
            'status' => 'pending',
        ]);

        $service = new class(app(TripService::class), app(\App\Services\ActivityLogService::class)) extends PaymentService
        {
            /** @var array<string, array<string, mixed>> */
            public array $remoteStatuses = [];

            protected function fetchRemoteStatus(string $orderId): ?array
            {
                return $this->remoteStatuses[$orderId] ?? null;
            }
        };

        $service->remoteStatuses = [
            'OT-SYNC-0001-111' => [
                'order_id' => 'OT-SYNC-0001-111',
                'status_code' => '200',
                'gross_amount' => '500000.00',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
            ],
            'OT-SYNC-0001-222' => [
                'order_id' => 'OT-SYNC-0001-222',
                'status_code' => '200',
                'gross_amount' => '500000.00',
                'transaction_status' => 'pending',
            ],
        ];

        $result = $service->syncStatus($registration);

        $this->assertSame('terdaftar', $result['status']);
        $this->assertSame('terdaftar', $registration->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'midtrans_order_id' => 'OT-SYNC-0001-111',
            'status' => 'settlement',
        ]);
    }
}
