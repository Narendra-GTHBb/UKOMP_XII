<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OtpCode;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserWebFullAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_pages_link_to_real_google_oauth(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(asset('images/tripwise-mark.svg').'?v=2', false)
            ->assertSee('Masuk dengan Google')
            ->assertSee(route('auth.google', ['action' => 'login']), false)
            ->assertDontSee('narendraamurtiwijaya@gmail.com');

        $this->get('/register')
            ->assertOk()
            ->assertSee(asset('images/tripwise-mark.svg').'?v=2', false)
            ->assertSee('Daftar dengan Google')
            ->assertSee(route('auth.google', ['action' => 'register']), false)
            ->assertSee('action="'.route('register.post').'"', false)
            ->assertSee('name="first_name"', false)
            ->assertSee('name="last_name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_admin_can_switch_to_user_login_from_public_homepage(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin-switch@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(asset('images/tripwise-mark.svg').'?v=2', false)
            ->assertSee('Dashboard Admin')
            ->assertSee('Masuk sebagai pengguna')
            ->assertSee('name="switch_to_user" value="1"', false)
            ->assertDontSee('Masuk ke akun');

        $this->post(route('logout'), ['switch_to_user' => '1'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('login'))->assertOk();

        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user-switch@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Portal Saya')
            ->assertSee('name="switch_to_admin" value="1"', false);

        $this->post(route('logout'), ['switch_to_admin' => '1'])
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_google_registration_requires_otp_before_creating_account(): void
    {
        config([
            'services.google.client_id' => 'web-client-id',
            'services.google.client_secret' => 'web-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8765/auth/google/callback',
        ]);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ]),
            'www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-user-otp-register',
                'email' => 'google-new@example.com',
                'email_verified' => true,
                'name' => 'Google New User',
                'given_name' => 'Google',
                'family_name' => 'New User',
                'picture' => 'https://example.com/avatar.png',
            ]),
        ]);

        $this->get(route('auth.google', ['action' => 'register']))
            ->assertRedirectContains('accounts.google.com');
        $state = session('google_oauth_state');
        $this->assertNotEmpty($state);

        $this->get(route('auth.google.callback', [
            'code' => 'authorization-code',
            'state' => $state,
        ]))->assertRedirect(route('otp.verify.form'));

        $this->assertSame('google-new@example.com', session('otp_email'));
        $this->assertSame('register', session('otp_action'));
        $this->assertDatabaseMissing('users', ['email' => 'google-new@example.com']);

        $otp = OtpCode::where('email', 'google-new@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('888999')]);

        $verifyResponse = $this->post(route('otp.verify'), [
            'email' => 'google-new@example.com',
            'code' => '888999',
        ]);

        $verifyResponse->assertRedirect(route('user.dashboard'));

        $user = User::where('email', 'google-new@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('google-user-otp-register', $user->google_id);
        $this->assertEquals('Google New User', $user->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_login_keeps_email_otp_verification_for_existing_accounts(): void
    {
        config([
            'services.google.client_id' => 'web-client-id',
            'services.google.client_secret' => 'web-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8765/auth/google/callback',
        ]);
        Mail::fake();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ]),
            'www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-existing-user',
                'email' => 'existing@example.com',
                'email_verified' => true,
                'name' => 'Existing Google User',
            ]),
        ]);
        $user = User::create([
            'name' => 'Existing Google User',
            'email' => 'existing@example.com',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->get(route('auth.google', ['action' => 'login']))
            ->assertRedirectContains('accounts.google.com');
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', [
            'code' => 'authorization-code',
            'state' => $state,
        ]))->assertRedirect(route('otp.verify.form'));

        $this->assertGuest();
        $this->assertSame('login', session('otp_action'));
        $otp = OtpCode::where('email', 'existing@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('654321')]);

        $this->post(route('otp.verify'), [
            'email' => 'existing@example.com',
            'code' => '654321',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-existing-user', $user->fresh()->google_id);
    }

    public function test_google_callback_rejects_an_invalid_oauth_state(): void
    {
        config([
            'services.google.client_id' => 'web-client-id',
            'services.google.client_secret' => 'web-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8765/auth/google/callback',
        ]);
        Http::fake();

        $this->get(route('auth.google', ['action' => 'register']))
            ->assertRedirectContains('accounts.google.com');

        $this->get(route('auth.google.callback', [
            'code' => 'authorization-code',
            'state' => 'invalid-state',
        ]))->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        Http::assertNothingSent();
    }

    public function test_manual_register_requires_otp_verification_before_creating_account(): void
    {
        // 1. Submit form register
        $response = $this->post('/register', [
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        // Harus diarahkan ke halaman OTP terlebih dahulu
        $response->assertRedirect(route('otp.verify.form'));
        $this->assertEquals('budi@example.com', session('otp_email'));

        // OTP dibuat
        $otp = OtpCode::where('email', 'budi@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('112233')]);

        // 2. Verifikasi OTP
        $verifyResponse = $this->post(route('otp.verify'), [
            'email' => 'budi@example.com',
            'code' => '112233',
        ]);

        $verifyResponse->assertRedirect(route('user.dashboard'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Budi Santoso', $user->name);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertEquals('user', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_manual_register_allows_a_single_word_name(): void
    {
        $this->post('/register', [
            'first_name' => 'Budi',
            'email' => 'budi-single@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.form'));

        $this->assertSame('Budi', session('pending_registration.name'));
    }

    public function test_manual_login_requires_otp_verification_before_authenticating(): void
    {
        $user = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // 1. Submit login
        $response = $this->post('/login', [
            'email' => 'siti@example.com',
            'password' => 'secret123',
        ]);

        // Harus diarahkan ke halaman OTP terlebih dahulu
        $response->assertRedirect(route('otp.verify.form'));
        $this->assertEquals('siti@example.com', session('otp_email'));

        // OTP dibuat
        $otp = OtpCode::where('email', 'siti@example.com')->latest('id')->first();
        $this->assertNotNull($otp);
        $otp->update(['code_hash' => Hash::make('445566')]);

        // 2. Submit OTP
        $verifyResponse = $this->post(route('otp.verify'), [
            'email' => 'siti@example.com',
            'code' => '445566',
        ]);

        $verifyResponse->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_user_can_set_password_after_email_otp(): void
    {
        Mail::fake();
        $user = User::create([
            'name' => 'Google User',
            'email' => 'google-password@example.com',
            'password' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('user.profile'))
            ->assertOk()
            ->assertSee('Atur kata sandi')
            ->assertSee('Kirim OTP email')
            ->assertSee('Alamat email')
            ->assertSee('readonly', false)
            ->assertSee('Kode OTP email')
            ->assertSee('Status akun')
            ->assertSee('Belum terverifikasi');

        $this->actingAs($user)
            ->post(route('user.profile.password.otp'))
            ->assertRedirect();

        $otp = OtpCode::where('email', $user->email)->latest('id')->firstOrFail();
        $otp->update(['code_hash' => Hash::make('123456')]);

        $this->actingAs($user)
            ->put(route('user.profile.password'), [
                'code' => '123456',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_web_password_change_still_requires_the_current_password(): void
    {
        $user = User::create([
            'name' => 'Password User',
            'email' => 'web-password@example.com',
            'password' => 'old-password',
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('user.profile'))
            ->assertOk()
            ->assertSee('Kata sandi saat ini')
            ->assertDontSee('Kode OTP email');

        $this->actingAs($user)
            ->put(route('user.profile.password'), [
                'current_password' => 'old-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_user_can_access_dashboard_and_book_trip(): void
    {
        $user = User::create([
            'name' => 'Pendaki Hebat',
            'email' => 'pendaki@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Gunung', 'slug' => 'gunung']);

        $trip = TripPackage::create([
            'category_id' => $category->id,
            'title' => 'Ekspedisi Rinjani 4D3N',
            'slug' => 'ekspedisi-rinjani-4d3n',
            'destination' => 'Lombok, NTB',
            'description' => 'Petualangan seru mendaki Gunung Rinjani dan danau Segara Anak.',
            'itinerary' => "Hari 1: Sembalun ke Pos 3\nHari 2: Pos 3 ke Plawangan\nHari 3: Summit Attack\nHari 4: Turun ke Torean",
            'departure_date' => now()->addDays(14),
            'return_date' => now()->addDays(18),
            'price' => 1500000,
            'quota' => 10,
            'status' => 'dibuka',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        // 1. Dashboard
        $dashResponse = $this->actingAs($user)->get(route('user.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Ekspedisi Rinjani 4D3N');

        $tripResponse = $this->actingAs($user)->get(route('user.trip.detail', $trip->slug));
        $tripResponse->assertStatus(200);
        $tripResponse->assertSee('Ekspedisi Rinjani 4D3N');
        $tripResponse->assertSee('Rencana perjalanan');
        $tripResponse->assertSee('Rp 1.500.000');

        // 2. Trip Register Form
        $formResponse = $this->actingAs($user)->get(route('user.trip.register', $trip->slug));
        $formResponse->assertStatus(200);
        $formResponse->assertSee('Formulir pendaftaran');
        $formResponse->assertSee('name="participant_name"', false);
        $formResponse->assertSee('name="emergency_phone"', false);
        $formResponse->assertSee('Sisa kuota');

        // 3. Submit Registration
        $registerResponse = $this->actingAs($user)->post(route('user.trip.register.post', $trip->slug), [
            'participant_name' => 'Pendaki Hebat',
            'nik' => '3201010101010001',
            'phone' => '081234567890',
            'emergency_name' => 'Keluarga Pendaki',
            'emergency_phone' => '089876543210',
        ]);

        $registration = TripRegistration::where('user_id', $user->id)->first();
        $this->assertNotNull($registration);
        $this->assertEquals('menunggu_bayar', $registration->status);
        $this->assertEquals('3201010101010001', $registration->nik);

        $registerResponse->assertRedirect(route('user.bookings.show', $registration));

        $pendingBookingsResponse = $this->actingAs($user)->get(route('user.bookings'));
        $pendingBookingsResponse->assertStatus(200);
        $pendingBookingsResponse->assertSee($registration->registration_code);
        $pendingBookingsResponse->assertSee('Menunggu pembayaran');
        $pendingBookingsResponse->assertSee('Lihat detail & bayar');
        $pendingBookingsResponse->assertSee('data-filter="menunggu_bayar"', false);

        // 4. Booking detail page
        $detailResponse = $this->actingAs($user)->get(route('user.bookings.show', $registration));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee($registration->registration_code);
        $detailResponse->assertSee('Menunggu pembayaran');
        $detailResponse->assertSee('Midtrans Snap');

        // 5. Test Payment Simulation (Demo lokal; default nonaktif di production)
        config(['payment.simulation_enabled' => true]);
        $simResponse = $this->actingAs($user)->post(route('user.bookings.simulate-pay', $registration));
        $simResponse->assertRedirect();

        $registration->refresh();
        $this->assertEquals('terdaftar', $registration->status);
        $this->assertNotNull($registration->paid_at);

        // 6. Check detail page after payment: WhatsApp group appears!
        $paidResponse = $this->actingAs($user)->get(route('user.bookings.show', $registration));
        $paidResponse->assertStatus(200);
        $paidResponse->assertSee('Lunas & terdaftar');

        $ticketResponse = $this->actingAs($user)->get(route('user.bookings.ticket', $registration));
        $ticketResponse->assertStatus(200);
        $ticketResponse->assertSee('E-Tiket Reservasi');
        $ticketResponse->assertSee($registration->registration_code);
        $ticketResponse->assertSee('Pendaki Hebat');

        $dashboardResponse = $this->actingAs($user)->get(route('user.dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Trip terdekat Anda');
        $dashboardResponse->assertSee($registration->registration_code);

        $bookingsResponse = $this->actingAs($user)->get(route('user.bookings'));
        $bookingsResponse->assertStatus(200);
        $bookingsResponse->assertSee($registration->registration_code);
        $bookingsResponse->assertSee('Terdaftar & lunas');
        $bookingsResponse->assertSee('E-tiket');
    }
}
