<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\TourGuideController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\UserAuthController;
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
// 🌐 HALAMAN PUBLIK
// ==========================================
Route::get('/', function () {
    $trips = TripPackage::published()->open()->with('category')->latest('id')->take(6)->get();

    return view('welcome', compact('trips'));
})->name('home');

Route::get('/trips/{trip:slug}', function (TripPackage $trip) {
    $trip->load(['category', 'announcements']);
    $tripService = app(TripService::class);
    $trip->available_slots = $tripService->getAvailableSlots($trip);

    return view('trip_detail', compact('trip'));
})->name('trips.detail');

// ==========================================
// 🔐 AUTH USER (Email/Pass, OTP, Google)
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

    // Google OAuth
    Route::get('/auth/google', [UserAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [UserAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

Route::post('/logout', [UserAuthController::class, 'logout'])->name('logout')->middleware('auth');

// ==========================================
// 🎒 PORTAL USER (Role: User)
// ==========================================
Route::middleware(['auth', 'role.user'])->prefix('user')->name('user.')->group(function () {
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
// 🔐 AUTH ADMIN
// ==========================================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout')->middleware('auth');

    // ==========================================
    // 🛡️ ADMIN PANEL (Role: Admin)
    // ==========================================
    Route::middleware(['auth', 'role.admin'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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
        Route::delete('/trips/{trip}/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('trips.announcements.destroy');

        // Pendaftar
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/trips/{trip}/registrations', [RegistrationController::class, 'tripRegistrations'])->name('trips.registrations');
        Route::get('/trips/{trip}/registrations/print', [RegistrationController::class, 'printManifest'])->name('trips.registrations.print');
        Route::get('/trips/{trip}/registrations/export', [RegistrationController::class, 'exportCsv'])->name('trips.registrations.export');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::post('/registrations/{registration}/refund', [RegistrationController::class, 'markRefunded'])->name('registrations.refund');

        // Kelola Tour Guide (Pemandu Lapangan)
        Route::resource('guides', TourGuideController::class)->except(['create', 'show', 'edit']);

        // Kelola Pengguna
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    });
});
