<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Services\TicketQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * QR e-tiket: QR memuat URL verifikasi bertanda tangan, dan halaman
 * verifikasi publik hanya menampilkan data yang aman.
 */
class TicketQrTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $participant;

    private TripPackage $trip;

    private TripRegistration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin QR',
            'email' => 'admin.qr@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->participant = User::create([
            'name' => 'Peserta QR',
            'email' => 'peserta.qr@test.com',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $this->trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Trip QR Bromo',
            'slug' => 'trip-qr-bromo',
            'destination' => 'Bromo, Jawa Timur',
            'description' => 'Deskripsi',
            'itinerary' => 'Hari 1',
            'departure_date' => now()->addDays(10)->toDateString(),
            'departure_time' => '23:00:00',
            'return_date' => now()->addDays(11)->toDateString(),
            'price' => 500000,
            'quota' => 10,
            'meeting_point' => 'Stasiun Malang Kota Baru',
            'meeting_time' => '22:30:00',
            'pic_name' => 'Budi Santoso',
            'pic_phone' => '081233445566',
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->registration = TripRegistration::create([
            'registration_code' => 'OT-QR-0001',
            'user_id' => $this->participant->id,
            'trip_package_id' => $this->trip->id,
            'participant_name' => 'Rina Wulandari',
            'nik' => '3201010101900001',
            'phone' => '089876543210',
            'emergency_name' => 'Bapak Hartono',
            'emergency_phone' => '081122334455',
            'amount' => 500000,
            'pax_count' => 1,
            'status' => 'terdaftar',
            'paid_at' => now(),
        ]);
    }

    public function test_qr_service_builds_signed_verification_url(): void
    {
        $service = app(TicketQrService::class);
        $url = $service->verificationUrl($this->registration);

        $this->assertStringContainsString('/t/OT-QR-0001', $url);
        $this->assertStringContainsString('sig='.$service->signature('OT-QR-0001'), $url);
        $this->assertTrue($service->isValidSignature('OT-QR-0001', $service->signature('OT-QR-0001')));
        $this->assertFalse($service->isValidSignature('OT-QR-0001', 'palsu'));
    }

    public function test_qr_service_returns_svg_markup(): void
    {
        $svg = app(TicketQrService::class)->svgForRegistration($this->registration, 160);

        $this->assertStringStartsWith('<svg', trim($svg));
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function test_ticket_page_renders_qr_code(): void
    {
        $this->actingAs($this->participant)
            ->get(route('user.bookings.ticket', $this->registration))
            ->assertStatus(200)
            ->assertSee('QR check-in peserta')
            ->assertSee('<svg', false);
    }

    public function test_public_verify_page_opens_with_valid_signature(): void
    {
        $url = app(TicketQrService::class)->verificationUrl($this->registration);

        $this->get($url)
            ->assertStatus(200)
            ->assertSee('Tiket Valid')
            ->assertSee('OT-QR-0001')
            ->assertSee('Rina Wulandari')
            ->assertSee('Trip QR Bromo')
            ->assertSee('Stasiun Malang Kota Baru');
    }

    public function test_public_verify_page_never_shows_sensitive_data(): void
    {
        $url = app(TicketQrService::class)->verificationUrl($this->registration);

        $response = $this->get($url)->assertStatus(200);

        // NIK dan kontak darurat tidak boleh muncul di halaman publik.
        $response->assertDontSee('3201010101900001');
        $response->assertDontSee('Bapak Hartono');
        $response->assertDontSee('081122334455');
        $response->assertDontSee('089876543210');
    }

    public function test_public_verify_page_rejects_invalid_signature(): void
    {
        $this->get(route('tickets.verify', ['code' => 'OT-QR-0001', 'sig' => 'tidakvalid']))
            ->assertStatus(404);
    }

    public function test_public_verify_page_returns_404_for_unknown_code(): void
    {
        $service = app(TicketQrService::class);

        $this->get(route('tickets.verify', [
            'code' => 'OT-TIDAK-ADA',
            'sig' => $service->signature('OT-TIDAK-ADA'),
        ]))->assertStatus(404);
    }

    public function test_cancelled_registration_shows_invalid_ticket_status(): void
    {
        $this->registration->update(['status' => 'dibatalkan']);
        $url = app(TicketQrService::class)->verificationUrl($this->registration);

        $this->get($url)
            ->assertStatus(200)
            ->assertSee('Tiket Dibatalkan');
    }

    public function test_unpaid_registration_shows_pending_status(): void
    {
        $this->registration->update(['status' => 'menunggu_bayar', 'paid_at' => null]);
        $url = app(TicketQrService::class)->verificationUrl($this->registration);

        $this->get($url)
            ->assertStatus(200)
            ->assertSee('Belum Lunas');
    }

    public function test_admin_registration_detail_shows_qr_block(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.registrations.show', $this->registration))
            ->assertStatus(200)
            ->assertSee('QR Verifikasi Tiket');
    }

    public function test_api_detail_exposes_valid_signed_ticket_url(): void
    {
        $response = $this->actingAs($this->participant, 'sanctum')
            ->getJson("/api/registrations/{$this->registration->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'terdaftar');

        $absoluteUrl = (string) $response->json('data.ticket_verify_url');
        $relativePath = (string) $response->json('data.ticket_verify_path');

        // URL absolut memakai APP_URL
        $this->assertStringContainsString('/t/OT-QR-0001?sig=', $absoluteUrl);
        // Path relatif dipakai APK agar host-nya sesuai environment perangkat
        $this->assertStringStartsWith('/t/OT-QR-0001?sig=', $relativePath);

        parse_str((string) parse_url($absoluteUrl, PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('sig', $query);
        $this->assertTrue(
            app(TicketQrService::class)->isValidSignature('OT-QR-0001', (string) $query['sig']),
            'Tanda tangan pada URL tiket API harus valid.'
        );

        // URL yang dikirim API benar-benar bisa dibuka.
        $this->get($absoluteUrl)->assertStatus(200);
    }

    public function test_api_detail_hides_ticket_url_before_payment(): void
    {
        $this->registration->update(['status' => 'menunggu_bayar', 'paid_at' => null]);

        $this->actingAs($this->participant, 'sanctum')
            ->getJson("/api/registrations/{$this->registration->id}")
            ->assertOk()
            ->assertJsonPath('data.ticket_verify_url', null)
            ->assertJsonPath('data.ticket_verify_path', null);
    }

    public function test_api_detail_never_leaks_full_nik(): void
    {
        $response = $this->actingAs($this->participant, 'sanctum')
            ->getJson("/api/registrations/{$this->registration->id}")
            ->assertOk();

        $this->assertStringNotContainsString('3201010101900001', $response->getContent());
        $this->assertStringContainsString('3201****', $response->json('data.passengers.0.nik_masked'));
    }
}
