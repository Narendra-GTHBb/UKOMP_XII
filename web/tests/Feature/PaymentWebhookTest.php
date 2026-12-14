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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private TripPackage $trip;

    private TripRegistration $registration;

    private Transaction $transaction;

    private string $orderId = 'OT-TEST-001-1700000000';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => 'test-server-key',
            'midtrans.client_key' => 'test-client-key',
            'midtrans.is_production' => false,
        ]);

        $this->user = User::create([
            'name' => 'Peserta Tes',
            'email' => 'webhook-test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin Tes',
            'email' => 'webhook-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung-webhook']);

        $this->trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Webhook Test',
            'slug' => 'trip-webhook-test',
            'destination' => 'Lombok',
            'description' => 'Trip untuk tes webhook.',
            'itinerary' => 'Hari 1: tes',
            'departure_date' => now()->addDays(10),
            'return_date' => now()->addDays(12),
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $this->registration = TripRegistration::create([
            'registration_code' => 'OT-TEST-001',
            'user_id' => $this->user->id,
            'trip_package_id' => $this->trip->id,
            'participant_name' => 'Peserta Tes',
            'nik' => '3201010101900001',
            'phone' => '081234567890',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081234567891',
            'amount' => 500000,
            'status' => 'menunggu_bayar',
        ]);

        $this->transaction = Transaction::create([
            'trip_registration_id' => $this->registration->id,
            'midtrans_order_id' => $this->orderId,
            'snap_token' => 'snap-test-token',
            'gross_amount' => 500000,
            'status' => 'pending',
        ]);
    }

    public function test_valid_signature_settlement_marks_registration_paid_and_is_idempotent(): void
    {
        $response = $this->postJson('/api/payment/callback', $this->signedPayload());

        $response->assertOk()->assertJsonPath('success', true);

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertNotNull($this->registration->paid_at);
        $this->assertSame('settlement', $this->transaction->status);
        $this->assertNotNull($this->transaction->paid_at);

        $paidAt = $this->registration->paid_at;

        $this->travel(5)->minutes();

        $this->postJson('/api/payment/callback', $this->signedPayload())
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertSame('settlement', $this->transaction->status);
        $this->assertEquals($paidAt, $this->registration->paid_at);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_invalid_signature_cannot_mark_paid_from_untrusted_payload(): void
    {
        $fake = $this->bindFakePaymentService(remoteStatus: null);

        $response = $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'not-a-valid-signature',
        ]));

        $response->assertStatus(400)->assertJsonPath('success', false);

        $this->assertTrue($fake->remoteCalled);
        $this->assertRegistrationUnchanged();
    }

    public function test_invalid_signature_uses_midtrans_status_instead_of_payload_status(): void
    {
        $this->bindFakePaymentService(remoteStatus: $this->remoteStatus('pending'));

        // Payload palsu mengaku settlement, tetapi Midtrans masih pending.
        $response = $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'invalid',
            'transaction_status' => 'settlement',
        ]));

        $response->assertOk()->assertJsonPath('success', true);

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('menunggu_bayar', $this->registration->status);
        $this->assertNull($this->registration->paid_at);
        $this->assertSame('pending', $this->transaction->status);
    }

    public function test_invalid_signature_remote_settlement_is_used_as_source_of_truth(): void
    {
        $this->bindFakePaymentService(remoteStatus: $this->remoteStatus('settlement'));

        // Payload palsu mengaku expire, tetapi Midtrans sudah settlement.
        $response = $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'invalid',
            'transaction_status' => 'expire',
        ]));

        $response->assertOk()->assertJsonPath('success', true);

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertNotNull($this->registration->paid_at);
        $this->assertSame('settlement', $this->transaction->status);
    }

    public function test_invalid_signature_rejects_remote_order_id_mismatch(): void
    {
        $remote = $this->remoteStatus('settlement');
        $remote['order_id'] = 'OT-LAIN-1700000000';

        $this->bindFakePaymentService($remote);

        $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'invalid',
        ]))->assertStatus(400);

        $this->assertRegistrationUnchanged();
    }

    public function test_invalid_signature_rejects_remote_error_status(): void
    {
        $remote = $this->remoteStatus('settlement');
        $remote['status_code'] = '404';

        $this->bindFakePaymentService($remote);

        $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'invalid',
        ]))->assertStatus(400);

        $this->assertRegistrationUnchanged();
    }

    public function test_gross_amount_mismatch_is_rejected_without_state_change(): void
    {
        $response = $this->postJson('/api/payment/callback', $this->signedPayload([
            'gross_amount' => '1000.00',
        ]));

        $response->assertStatus(400)->assertJsonPath('success', false);

        $this->assertRegistrationUnchanged();
    }

    public function test_remote_gross_amount_mismatch_is_rejected_without_state_change(): void
    {
        $this->bindFakePaymentService(remoteStatus: $this->remoteStatus('settlement', '1000.00'));

        $this->postJson('/api/payment/callback', $this->signedPayload([
            'signature_key' => 'invalid',
        ]))->assertStatus(400);

        $this->assertRegistrationUnchanged();
    }

    public function test_unknown_order_is_rejected_without_creating_transaction(): void
    {
        $payload = $this->signedPayload([
            'order_id' => 'OT-TIDAK-DIKENAL-1700000000',
        ]);

        $this->postJson('/api/payment/callback', $payload)
            ->assertStatus(400)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertRegistrationUnchanged();
    }

    public function test_capture_with_challenge_fraud_status_does_not_mark_paid(): void
    {
        $response = $this->postJson('/api/payment/callback', $this->signedPayload([
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]));

        $response->assertOk();

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('menunggu_bayar', $this->registration->status);
        $this->assertNull($this->registration->paid_at);
        // Enum transaksi tidak menyimpan 'capture'; challenge tetap pending.
        $this->assertSame('pending', $this->transaction->status);
    }

    public function test_expire_cancels_pending_registration(): void
    {
        $this->postJson('/api/payment/callback', $this->signedPayload([
            'transaction_status' => 'expire',
        ]))->assertOk();

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('kadaluarsa', $this->registration->status);
        $this->assertSame('expire', $this->transaction->status);
    }

    public function test_expire_after_settlement_does_not_downgrade_paid_state(): void
    {
        $this->postJson('/api/payment/callback', $this->signedPayload())->assertOk();

        $paidAt = $this->registration->fresh()->paid_at;

        $this->postJson('/api/payment/callback', $this->signedPayload([
            'transaction_status' => 'expire',
        ]))->assertOk();

        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertSame('settlement', $this->transaction->status);
        $this->assertEquals($paidAt, $this->registration->paid_at);
    }

    public function test_late_settlement_recovers_cancelled_registration_when_slot_is_available(): void
    {
        $this->registration->update(['status' => 'dibatalkan']);

        $this->postJson('/api/payment/callback', $this->signedPayload())
            ->assertOk();

        $this->registration->refresh();

        $this->assertSame('terdaftar', $this->registration->status);
        $this->assertNotNull($this->registration->paid_at);
    }

    private function signedPayload(array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => $this->orderId,
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ], $overrides);

        if (! array_key_exists('signature_key', $overrides)) {
            $payload['signature_key'] = hash('sha512', implode('', [
                $payload['order_id'],
                $payload['status_code'],
                $payload['gross_amount'],
                config('midtrans.server_key'),
            ]));
        }

        return $payload;
    }

    private function remoteStatus(string $status, string $grossAmount = '500000.00'): array
    {
        return [
            'order_id' => $this->orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ];
    }

    private function bindFakePaymentService(?array $remoteStatus): FakePaymentService
    {
        $fake = new FakePaymentService(
            app(TripService::class),
            app(\App\Services\ActivityLogService::class),
        );
        $fake->remoteStatus = $remoteStatus;

        $this->app->instance(PaymentService::class, $fake);

        return $fake;
    }

    private function assertRegistrationUnchanged(): void
    {
        $this->registration->refresh();
        $this->transaction->refresh();

        $this->assertSame('menunggu_bayar', $this->registration->status);
        $this->assertNull($this->registration->paid_at);
        $this->assertSame('pending', $this->transaction->status);
        $this->assertNull($this->transaction->paid_at);
    }
}

class FakePaymentService extends PaymentService
{
    public ?array $remoteStatus = null;

    public bool $remoteCalled = false;

    protected function fetchRemoteStatus(string $orderId): ?array
    {
        $this->remoteCalled = true;

        return $this->remoteStatus;
    }
}
