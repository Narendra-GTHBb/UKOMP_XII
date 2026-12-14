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
 * Aksi massal "Tandai Sudah Refund" untuk pendaftaran pada trip yang dibatalkan.
 */
class AdminBulkRefundTest extends TestCase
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
            'name' => 'Admin Refund',
            'email' => 'admin.refund@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->participant = User::create([
            'name' => 'Peserta Refund',
            'email' => 'peserta.refund@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $this->trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Refund Massal',
            'slug' => 'trip-refund-massal',
            'destination' => 'Bromo',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'status' => 'dibatalkan',
            'is_published' => true,
            'created_by' => $this->admin->id,
        ]);
    }

    private function registration(array $overrides = []): TripRegistration
    {
        $this->counter++;

        return TripRegistration::create(array_merge([
            'registration_code' => 'OT-RFD-'.str_pad((string) $this->counter, 4, '0', STR_PAD_LEFT),
            'user_id' => $this->participant->id,
            'trip_package_id' => $this->trip->id,
            'participant_name' => 'Peserta Refund '.$this->counter,
            'nik' => '320101010190000'.$this->counter,
            'phone' => '08123456780'.$this->counter,
            'emergency_name' => 'Kontak '.$this->counter,
            'emergency_phone' => '08112233445'.$this->counter,
            'amount' => 500000,
            'pax_count' => 1,
            'status' => 'terdaftar',
            'paid_at' => now()->subDay(),
            'refund_status' => 'perlu_refund',
        ], $overrides));
    }

    public function test_bulk_action_marks_only_registrations_that_need_refund(): void
    {
        $needsRefundA = $this->registration();
        $needsRefundB = $this->registration();
        $alreadyRefunded = $this->registration([
            'refund_status' => 'sudah_refund',
            'refunded_at' => now()->subDay(),
        ]);
        $noRefund = $this->registration(['refund_status' => null]);

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-refund'), [
                'ids' => [$needsRefundA->id, $needsRefundB->id, $alreadyRefunded->id, $noRefund->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('sudah_refund', $needsRefundA->refresh()->refund_status);
        $this->assertSame('sudah_refund', $needsRefundB->refresh()->refund_status);
        $this->assertNotNull($needsRefundA->refunded_at);

        // Yang sudah refund sebelumnya tidak diubah waktunya.
        $this->assertSame('sudah_refund', $alreadyRefunded->refresh()->refund_status);
        $this->assertTrue($alreadyRefunded->refunded_at->lt(now()->subHours(12)));

        // Yang memang tidak butuh refund tetap null.
        $this->assertNull($noRefund->refresh()->refund_status);
    }

    public function test_bulk_action_is_recorded_in_activity_log(): void
    {
        $registration = $this->registration();

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-refund'), ['ids' => [$registration->id]])
            ->assertRedirect();

        $log = ActivityLog::where('action', 'registration.refunded')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertStringContainsString('1 pendaftaran ditandai sudah refund', $log->description);
        $this->assertStringContainsString($registration->registration_code, $log->description);
    }

    public function test_bulk_action_requires_at_least_one_id(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-refund'), ['ids' => []])
            ->assertSessionHasErrors('ids');
    }

    public function test_bulk_action_rejects_unknown_id(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-refund'), ['ids' => [999999]])
            ->assertSessionHasErrors('ids.0');
    }

    public function test_bulk_action_warns_when_nothing_needs_refund(): void
    {
        $noRefund = $this->registration(['refund_status' => null]);

        $this->actingAs($this->admin)
            ->post(route('admin.registrations.bulk-refund'), ['ids' => [$noRefund->id]])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($noRefund->refresh()->refund_status);
    }

    public function test_refund_filter_lists_only_matching_rows(): void
    {
        $needsRefund = $this->registration();
        $alreadyRefunded = $this->registration([
            'refund_status' => 'sudah_refund',
            'refunded_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['refund_status' => 'perlu_refund']))
            ->assertStatus(200);

        $response->assertSee($needsRefund->registration_code);
        $response->assertDontSee($alreadyRefunded->registration_code);
    }

    public function test_bulk_action_is_admin_only(): void
    {
        $registration = $this->registration();

        $this->actingAs($this->participant)
            ->post(route('admin.registrations.bulk-refund'), ['ids' => [$registration->id]])
            ->assertStatus(403);

        $this->assertSame('perlu_refund', $registration->refresh()->refund_status);
    }
}
