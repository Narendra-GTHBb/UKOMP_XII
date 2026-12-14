<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SqlDemoController;
use App\Http\Controllers\Admin\TourGuideController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\UserAuthController;
use App\Http\Controllers\PublicTicketController;
use App\Http\Controllers\User\UserPortalController;
use App\Http\Middleware\EnsurePaymentSimulationIsEnabled;
use App\Models\TripPackage;
use App\Services\TripService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (OpenTrip)
|--------------------------------------------------------------------------
*/

// ==========================================
// HALAMAN PUBLIK
// ==========================================
Route::get('/', function () {
    $trips = TripPackage::published()->open()->with('category')->latest('id')->take(6)->get();

    return view('welcome', compact('trips'));
})->name('home');

// Verifikasi e-tiket lewat pindai QR (URL ditandatangani, tanpa login).
Route::get('/t/{code}', [PublicTicketController::class, 'verify'])
    ->middleware('throttle:60,1')
    ->name('tickets.verify');

Route::get('/trips/{trip:slug}', function (TripPackage $trip) {
    $trip->load(['category', 'announcements', 'images']);
    $tripService = app(TripService::class);
    $trip->available_slots = $tripService->getAvailableSlots($trip);

    return view('trip_detail', compact('trip'));
})->name('trips.detail');

// ==========================================
// AUTH USER (Email/Pass, OTP, Google)
// ==========================================
Route::middleware('guest')->group(function () {
    // Login & Register Form
    Route::get('/login', [UserAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [UserAuthController::class, 'login'])->name('login.post');
    Route::get('/register', [UserAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [UserAuthController::class, 'register'])->name('register.post');

    // OTP Auth
    Route::get('/otp/verify', [UserAuthController::class, 'showOtpForm'])->name('otp.verify.form');
    Route::post('/otp/send', [UserAuthController::class, 'sendOtp'])->middleware('throttle:otp-request')->name('otp.send');
    Route::post('/otp/verify', [UserAuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify')->name('otp.verify');
    Route::post('/otp/reset', [UserAuthController::class, 'resetEmail'])->name('otp.reset');

    // Lupa password (OTP -> password baru)
    Route::get('/forgot-password', [UserAuthController::class, 'showForgotPassword'])->name('password.forgot');
    Route::post('/forgot-password', [UserAuthController::class, 'sendPasswordResetOtp'])->middleware('throttle:otp-request')->name('password.forgot.send');
    Route::post('/forgot-password/verify', [UserAuthController::class, 'verifyPasswordResetOtp'])->middleware('throttle:otp-verify')->name('password.forgot.verify');
    Route::post('/forgot-password/reset', [UserAuthController::class, 'resetPassword'])->name('password.forgot.reset');

    // Google OAuth
    Route::get('/auth/google', [UserAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [UserAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

Route::post('/logout', [UserAuthController::class, 'logout'])->name('logout')->middleware('auth');

// ==========================================
// PORTAL USER (Role: User)
// ==========================================
Route::middleware(['auth', 'role.user', 'account.active'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/trips/{trip:slug}', [UserPortalController::class, 'tripDetail'])->name('trip.detail');
    Route::get('/trips/{trip:slug}/register', [UserPortalController::class, 'showRegisterForm'])->name('trip.register');
    Route::post('/trips/{trip:slug}/register', [UserPortalController::class, 'registerTrip'])->name('trip.register.post');

    Route::get('/bookings', [UserPortalController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/{registration}', [UserPortalController::class, 'bookingShow'])->name('bookings.show');
    Route::get('/bookings/{registration}/ticket', [UserPortalController::class, 'printTicket'])->name('bookings.ticket');
    Route::post('/bookings/{registration}/pay', [UserPortalController::class, 'payBooking'])->name('bookings.pay');
    Route::post('/bookings/{registration}/sync', [UserPortalController::class, 'syncBookingPayment'])->name('bookings.sync');
    Route::post('/bookings/{registration}/simulate-pay', [UserPortalController::class, 'simulatePayment'])
        ->middleware(EnsurePaymentSimulationIsEnabled::class)
        ->name('bookings.simulate-pay');
    Route::post('/bookings/{registration}/cancel', [UserPortalController::class, 'cancelBooking'])->name('bookings.cancel');

    Route::get('/profile', [UserPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [UserPortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password/otp', [UserPortalController::class, 'requestPasswordOtp'])
        ->middleware('throttle:otp-request')
        ->name('profile.password.otp');
    Route::put('/profile/password', [UserPortalController::class, 'updatePassword'])->name('profile.password');
});

// ==========================================
// AUTH ADMIN
// ==========================================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout')->middleware('auth');

    // ==========================================
// ADMIN PANEL (Role: Admin)
    // ==========================================
    Route::middleware(['auth', 'role.admin', 'account.active'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Profil akun admin yang sedang login
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Kategori Trip
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);

        // Paket Trip & Batch
        Route::get('/trips/{trip}/duplicate', [TripController::class, 'duplicate'])->name('trips.duplicate');
        Route::post('/trips/{trip}/duplicate', [TripController::class, 'storeDuplicate'])->name('trips.duplicate.store');
        Route::resource('trips', TripController::class);
        Route::post('/trips/{trip}/status', [TripController::class, 'updateStatus'])->name('trips.status');

        // Pengumuman per trip
        Route::get('/trips/{trip}/announcements', [AnnouncementController::class, 'index'])->name('trips.announcements.index');
        Route::post('/trips/{trip}/announcements', [AnnouncementController::class, 'store'])->name('trips.announcements.store');
        Route::put('/trips/{trip}/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('trips.announcements.update');
        Route::delete('/trips/{trip}/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('trips.announcements.destroy');

        // Galeri foto trip
        Route::post('/trips/{trip}/images', [TripController::class, 'storeImages'])->name('trips.images.store');
        Route::delete('/trips/{trip}/images/{image}', [TripController::class, 'destroyImage'])->name('trips.images.destroy');

        // Pendaftar
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/create', [RegistrationController::class, 'create'])->name('registrations.create');
        Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
        Route::get('/trips/{trip}/registrations', [RegistrationController::class, 'tripRegistrations'])->name('trips.registrations');
        Route::get('/trips/{trip}/registrations/print', [RegistrationController::class, 'printManifest'])->name('trips.registrations.print');
        Route::get('/trips/{trip}/registrations/export', [RegistrationController::class, 'exportCsv'])->name('trips.registrations.export');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::get('/registrations/{registration}/edit', [RegistrationController::class, 'edit'])->name('registrations.edit');
        Route::put('/registrations/{registration}', [RegistrationController::class, 'update'])->name('registrations.update');
        Route::post('/registrations/{registration}/refund', [RegistrationController::class, 'markRefunded'])->name('registrations.refund');
        Route::post('/registrations/bulk-refund', [RegistrationController::class, 'bulkMarkRefunded'])->name('registrations.bulk-refund');
        Route::post('/registrations/bulk-sync', [RegistrationController::class, 'bulkSyncPayments'])->name('registrations.bulk-sync');

        // Kelola Tour Guide (Pemandu Lapangan)
        Route::resource('guides', TourGuideController::class)->except(['create', 'show', 'edit']);

        // Laporan pendapatan
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');

        // Log Aktivitas (audit trail)
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');

        // Kelola Pengguna
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

        // Demo objek SQL (function, procedure, trigger) untuk penilaian keterampilan
        Route::get('/sql-demo', [SqlDemoController::class, 'index'])->name('sql-demo.index');
    });
});
