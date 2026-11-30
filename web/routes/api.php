<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\TripController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| OpenTrip API Routes (Tahap 1 - Konsumsi oleh Android User)
|--------------------------------------------------------------------------
*/

// ==========================================
// 🔓 PUBLIC ENDPOINTS (Tanpa Autentikasi)
// ==========================================

// Autentikasi OTP User
Route::post('/auth/otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:otp-request');
Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify');
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:otp-request');
Route::post('/auth/register/verify', [AuthController::class, 'verifyRegistration'])->middleware('throttle:otp-verify');
Route::post('/auth/google', [AuthController::class, 'google'])->middleware('throttle:otp-request');
Route::post('/auth/google/registration/verify', [AuthController::class, 'verifyGoogleRegistration'])->middleware('throttle:otp-verify');

// Katalog Trip & Kategori
Route::get('/trips', [TripController::class, 'index']);
Route::get('/trips/{trip}', [TripController::class, 'show']);
Route::get('/categories', [TripController::class, 'categories']);

// Midtrans Webhook Callback
Route::post('/payment/callback', [PaymentController::class, 'callback']);

// ==========================================
// 🔐 PROTECTED ENDPOINTS (auth:sanctum)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profil
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/profile/complete', [AuthController::class, 'completeProfile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/profile/password/otp/request', [AuthController::class, 'requestPasswordOtp'])->middleware('throttle:otp-request');
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Pendaftaran Trip
    Route::post('/registrations', [RegistrationController::class, 'store']);
    Route::get('/registrations', [RegistrationController::class, 'index']);
    Route::get('/registrations/{registration}', [RegistrationController::class, 'show']);
    Route::post('/registrations/{registration}/cancel', [RegistrationController::class, 'cancel']);

    // Pembayaran Midtrans Snap
    Route::post('/registrations/{registration}/pay', [PaymentController::class, 'pay']);
    Route::post('/registrations/{registration}/check-payment', [PaymentController::class, 'checkPayment']);

    // Pengumuman Trip (hanya untuk peserta yang sudah 'terdaftar')
    Route::get('/trips/{trip}/announcements', [AnnouncementController::class, 'index']);
});
