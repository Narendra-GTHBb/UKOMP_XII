<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Laporan pendapatan admin: ringkasan periode, rekap per trip, dan export CSV.
 */
class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $participant;

    private TripPackage $tripA;

    private TripPackage $tripB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Laporan',
            'email' => 'admin.laporan@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->participant = User::create([
            'name' => 'Peserta Laporan',
            'email' => 'peserta.laporan@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $this->tripA = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Bromo Laporan',
            'slug' => 'trip-bromo-laporan',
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

        $this->tripB = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip Karimun Laporan',
            'slug' => 'trip-karimun-laporan',
            'destination' => 'Karimunjawa',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(20)->toDateString(),
            'return_date' => now()->addDays(22)->toDateString(),
            'price' => 900000,
            'quota' => 4,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $this->admin->id,
        ]);
    }

    private function registration(TripPackage $trip, array $overrides = []): TripRegistration
    {
        static $counter = 0;
        $counter++;

        return TripRegistration::create(array_merge([
            'registration_code' => 'OT-LAP-'.str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
            'user_id' => $this->participant->id,
            'trip_package_id' => $trip->id,
            'participant_name' => 'Peserta '.$counter,
            'nik' => '320101010190000'.$counter,
            'phone' => '08123456780'.$counter,
            'emergency_name' => 'Kontak '.$counter,
            'emergency_phone' => '08112233445'.$counter,
            'amount' => $trip->price,
            'pax_count' => 1,
            'status' => 'terdaftar',
            'paid_at' => now(),
        ], $overrides));
    }

    public function test_report_sums_net_revenue_and_refunds(): void
    {
        $this->registration($this->tripA, ['pax_count' => 2, 'amount' => 1000000]);
        $this->registration($this->tripB, ['amount' => 900000]);
        // Refund yang sudah dikembalikan mengurangi pendapatan.
        $this->registration($this->tripB, [
            'amount' => 900000,
            'status' => 'dibatalkan',
            'refund_status' => 'sudah_refund',
            'refunded_at' => now(),
        ]);
        // Pendaftaran yang belum bayar tidak dihitung.
        $this->registration($this->tripA, ['status' => 'menunggu_bayar', 'paid_at' => null]);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]))
            ->assertStatus(200)
            ->assertSee('Laporan Pendapatan')
            ->assertSee('Trip Bromo Laporan')
            ->assertSee('Trip Karimun Laporan')
            ->assertSee('Rp1.900.000')   // kotor: 1.000.000 + 900.000
            ->assertSee('Rp1.000.000');  // bersih: 1.900.000 - 900.000 refund
    }

    public function test_report_filters_by_trip(): void
    {
        $this->registration($this->tripA, ['amount' => 500000]);
        $this->registration($this->tripB, ['amount' => 900000]);

        // Judul trip juga muncul di dropdown filter, jadi yang diperiksa adalah
        // tautan baris tabel (filter masih membawa parameter trip yang dipilih).
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['trip_id' => $this->tripB->id]))
            ->assertStatus(200)
            ->assertSee('admin/registrations?trip_package_id='.$this->tripB->id, false)
            ->assertDontSee('admin/registrations?trip_package_id='.$this->tripA->id, false);
    }

    public function test_report_period_outside_range_shows_empty_state(): void
    {
        $this->registration($this->tripA);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', [
                'from' => now()->subYear()->startOfYear()->toDateString(),
                'to' => now()->subYear()->endOfYear()->toDateString(),
            ]))
            ->assertStatus(200)
            ->assertSee('Belum ada pendapatan pada periode ini');
    }

    public function test_report_rejects_reversed_period_by_swapping(): void
    {
        $this->registration($this->tripA);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', [
                'from' => now()->addDays(5)->toDateString(),
                'to' => now()->subDays(5)->toDateString(),
            ]))
            ->assertStatus(200)
            ->assertSee('Trip Bromo Laporan');
    }

    public function test_csv_export_contains_trip_rows_and_total(): void
    {
        $this->registration($this->tripA, ['amount' => 500000]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.reports.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('LAPORAN PENDAPATAN TRIPWISE', $content);
        $this->assertStringContainsString('Trip Bromo Laporan', $content);
        $this->assertStringContainsString('TOTAL', $content);
        $this->assertStringContainsString('500000', $content);
    }

    public function test_reports_are_admin_only(): void
    {
        $this->actingAs($this->participant)->get(route('admin.reports.index'))->assertStatus(403);
    }

    public function test_guest_is_redirected_from_reports(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    }
}
