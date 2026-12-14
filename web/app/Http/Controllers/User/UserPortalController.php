<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePaymentSimulationIsEnabled;
use App\Models\Category;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Rules\IndonesianPhoneNumber;
use App\Rules\Nik;
use App\Rules\PersonName;
use App\Services\OtpService;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use App\Services\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserPortalController extends Controller
{
    public function __construct(
        protected TripService $tripService,
        protected RegistrationService $registrationService,
        protected PaymentService $paymentService,
        protected OtpService $otpService,
    ) {}

    /**
     * Dashboard User: Katalog Trip + Statistik Pribadi.
     */
    public function dashboard(Request $request): View
    {
        $this->tripService->syncTripStatuses();

        $user = Auth::user();

        $query = TripPackage::published()->open()->with('category')->latest('departure_date');

        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->query('category'));
            });
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        $trips = $query->get()->map(function ($trip) {
            $trip->available_slots = $this->tripService->getAvailableSlots($trip);

            return $trip;
        });

        $categories = Category::has('tripPackages')->get();

        $tripCount = $trips->count();
        $myRegistrations = $user->registrations()->count();
        $pendingPayments = $user->registrations()->where('status', 'menunggu_bayar')->count();
        $confirmedTrips = $user->registrations()->where('status', 'terdaftar')->count();

        $upcomingRegistration = $user->registrations()
            ->with(['tripPackage.category'])
            ->whereIn('status', ['menunggu_bayar', 'terdaftar'])
            ->whereHas('tripPackage', fn ($query) => $query->whereDate('departure_date', '>=', now()->toDateString()))
            ->get()
            ->sortBy(fn ($registration) => $registration->tripPackage?->departure_date?->timestamp ?? PHP_INT_MAX)
            ->first();

        $recentRegistrations = $user->registrations()
            ->with(['tripPackage.category'])
            ->latest('id')
            ->limit(3)
            ->get();

        return view('user.dashboard', compact(
            'trips',
            'categories',
            'tripCount',
            'myRegistrations',
            'pendingPayments',
            'confirmedTrips',
            'upcomingRegistration',
            'recentRegistrations'
        ));
    }

    /**
     * Halaman Detail Trip untuk User Terotentikasi.
     */
    public function tripDetail(TripPackage $trip): View
    {
        $trip->load(['category', 'announcements', 'images']);
        $availableSlots = $this->tripService->getAvailableSlots($trip);

        $existingRegistration = Auth::user()
            ->registrations()
            ->where('trip_package_id', $trip->id)
            ->whereIn('status', ['menunggu_bayar', 'terdaftar'])
            ->first();

        return view('user.trip-detail', compact('trip', 'availableSlots', 'existingRegistration'));
    }

    /**
     * Tampilkan form registrasi trip.
     */
    public function showRegisterForm(TripPackage $trip): View|RedirectResponse
    {
        $existingRegistration = Auth::user()
            ->registrations()
            ->where('trip_package_id', $trip->id)
            ->whereIn('status', ['menunggu_bayar', 'terdaftar'])
            ->first();

        if ($existingRegistration) {
            return redirect()->route('user.bookings.show', $existingRegistration)
                ->with('status', 'Anda sudah memiliki pendaftaran untuk trip ini.');
        }

        $availableSlots = $this->tripService->getAvailableSlots($trip);
        if ($availableSlots <= 0) {
            return redirect()->route('user.trip.detail', $trip->slug)
                ->withErrors(['quota' => 'Kuota pendaftaran untuk trip ini sudah penuh.']);
        }

        return view('user.trip-register', compact('trip', 'availableSlots'));
    }

    /**
     * Simpan pendaftaran trip baru.
     */
    public function registerTrip(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'participant_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', new Nik],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'emergency_name' => ['required', 'string', 'max:255'],
            'emergency_phone' => ['required', 'string', 'min:9', 'max:20'],
            'pax_count' => ['nullable', 'integer', 'min:1', 'max:6'],
            'passengers' => ['nullable', 'array'],
            'passengers.*.name' => ['required', 'string', 'max:255'],
            'passengers.*.nik' => ['required', 'digits:16', new Nik],
            'passengers.*.phone' => ['required', 'string', 'min:9', 'max:20'],
        ], [
            'participant_name.required' => 'Nama lengkap peserta wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'emergency_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_phone.required' => 'Nomor telepon darurat wajib diisi.',
            'pax_count.required' => 'Jumlah peserta wajib dipilih.',
            'passengers.*.name.required' => 'Nama setiap peserta tambahan wajib diisi.',
            'passengers.*.nik.digits' => 'NIK peserta tambahan harus 16 digit angka.',
            'passengers.*.phone.required' => 'Nomor HP peserta tambahan wajib diisi.',
        ]);

        $validated['trip_package_id'] = $trip->id;

        try {
            $registration = $this->registrationService->createRegistration(Auth::user(), $validated);

            return redirect()->route('user.bookings.show', $registration)
                ->with('success', 'Pendaftaran berhasil dibuat! Kode: '.$registration->registration_code);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Riwayat Pendaftaran Saya.
     */
    public function bookings(): View
    {
        Auth::user()->registrations()
            ->where('status', 'menunggu_bayar')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'kadaluarsa']);

        $registrations = Auth::user()
            ->registrations()
            ->with(['tripPackage.category'])
            ->latest('id')
            ->get();

        return view('user.bookings', compact('registrations'));
    }

    /**
     * Detail Pendaftaran Tunggal & Pembayaran Midtrans Snap.
     */
    public function bookingShow(TripRegistration $registration): View|JsonResponse
    {
        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        $this->registrationService->expireIfOverdue($registration);

        $registration->load(['tripPackage.category', 'tripPackage.tourGuide', 'tripPackage.images', 'transactions']);

        // Polling JSON untuk cek status dari frontend
        if (request()->wantsJson() || request()->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['status' => $registration->status]);
        }

        $snapToken = null;
        $clientKey = config('midtrans.client_key', env('MIDTRANS_CLIENT_KEY', ''));

        $pendingTx = $registration->transactions->where('status', 'pending')->first();
        if ($pendingTx && $pendingTx->snap_token) {
            $snapToken = $pendingTx->snap_token;
        }

        return view('user.booking-show', compact('registration', 'snapToken', 'clientKey'));
    }

    /**
     * Cetak E-Ticket Boarding Pass Peserta Lunas.
     */
    public function printTicket(TripRegistration $registration): View
    {
        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if ($registration->status !== 'terdaftar') {
            abort(400, 'E-Tiket hanya tersedia untuk peserta yang sudah lunas.');
        }

        $registration->load(['tripPackage.category', 'tripPackage.tourGuide', 'user', 'latestTransaction']);

        return view('user.ticket', compact('registration'));
    }

    /**
     * Request Snap Token untuk Pembayaran Web.
     */
    public function payBooking(TripRegistration $registration): RedirectResponse|JsonResponse
    {
        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if ($registration->status !== 'menunggu_bayar') {
            return back()->withErrors(['payment' => 'Pendaftaran ini tidak dalam status menunggu pembayaran.']);
        }

        try {
            $paymentMethod = request()->input('payment_method');
            if (! empty($paymentMethod) && ! in_array($paymentMethod, ['qris', 'va_bca', 'va_bni', 'gopay', 'credit_card'], true)) {
                if (request()->wantsJson() || request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Metode pembayaran tidak valid.',
                    ], 422);
                }

                return back()->withErrors(['payment' => 'Metode pembayaran tidak valid.']);
            }

            $snapData = $this->paymentService->createSnapToken($registration, $paymentMethod);

            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'snap_token' => $snapData['snap_token'],
                    'redirect_url' => $snapData['redirect_url'],
                ]);
            }

            return redirect()->away($snapData['redirect_url']);
        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();
            if (str_contains($errorMessage, 'ServerKey') || str_contains($errorMessage, 'null')) {
                $errorMessage = 'Kunci API Midtrans Sandbox belum aktif di file .env.';
            }

            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 422);
            }

            return back()->withErrors([
                'payment' => 'Gagal membuka Snap Midtrans: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Cek status pembayaran ke server Midtrans (Fallback tombol Cek Status).
     */
    public function syncBookingPayment(TripRegistration $registration): RedirectResponse|JsonResponse
    {
        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        $result = $this->paymentService->syncStatus($registration);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'status' => $result['status'],
            ]);
        }

        return back()->with('status_sync', $result['message']);
    }

    /**
     * Simulasi Pembayaran Lunas (Khusus Pengujian / Demo UKK).
     */
    public function simulatePayment(Request $request, TripRegistration $registration): RedirectResponse|JsonResponse
    {
        // Proteksi server-side: simulasi hanya untuk lokal/tes, bukan production.
        abort_unless(EnsurePaymentSimulationIsEnabled::enabled(), 404);

        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if ($registration->status !== 'menunggu_bayar') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Pendaftaran tidak dalam status menunggu pembayaran.'], 422);
            }

            return back()->withErrors(['payment' => 'Pendaftaran tidak dalam status menunggu pembayaran.']);
        }

        $paymentMethod = $request->input('payment_method', 'qris_sandbox');

        DB::transaction(function () use ($registration, $paymentMethod) {
            $latestTx = $registration->latestTransaction;
            if ($latestTx) {
                $latestTx->update([
                    'status' => 'settlement',
                    'payment_method' => $paymentMethod,
                    'paid_at' => now(),
                ]);
            } else {
                $registration->transactions()->create([
                    'midtrans_order_id' => $registration->registration_code.'-'.time(),
                    'gross_amount' => (int) $registration->amount,
                    'payment_method' => $paymentMethod,
                    'status' => 'settlement',
                    'paid_at' => now(),
                ]);
            }

            $registration->update([
                'status' => 'terdaftar',
                'paid_at' => now(),
            ]);
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Pembayaran via '.strtoupper(str_replace('_', ' ', $paymentMethod)).' berhasil dikonfirmasi!',
                'redirect_url' => route('user.bookings.show', $registration),
            ]);
        }

        return back()->with('success', 'Pembayaran via '.strtoupper(str_replace('_', ' ', $paymentMethod)).' berhasil dikonfirmasi LUNAS! Status Anda kini Terdaftar.');
    }

    /**
     * Batalkan pendaftaran (hanya status menunggu_bayar).
     */
    public function cancelBooking(TripRegistration $registration): RedirectResponse
    {
        if ($registration->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        try {
            $this->registrationService->cancelRegistration($registration, Auth::id());

            return redirect()->route('user.bookings')
                ->with('success', 'Pendaftaran berhasil dibatalkan.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Halaman Profil User.
     */
    public function profile(): View
    {
        return view('user.profile');
    }

    /**
     * Update Profil (Nama, Phone).
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', new PersonName],
            'phone' => ['nullable', 'string', 'max:20', new IndonesianPhoneNumber],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'phone' => IndonesianPhoneNumber::normalize($validated['phone'] ?? null),
        ]);

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * Kirim OTP untuk mengatur password pada akun yang belum memilikinya.
     */
    public function requestPasswordOtp(): RedirectResponse
    {
        $user = Auth::user();
        if ($user->password) {
            return back()->withErrors([
                'password' => 'Gunakan password saat ini untuk mengubah password akun.',
            ]);
        }

        $this->otpService->requestOtp($user->email);

        return back()->with('success', "Kode OTP telah dikirim ke {$user->email}.");
    }

    /**
     * Perbarui password menggunakan password lama atau OTP untuk akun tanpa password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
        ]);

        if ($user->password) {
            $currentPassword = $request->validate([
                'current_password' => ['required', 'string'],
            ])['current_password'];

            if (! Hash::check($currentPassword, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Password lama salah.',
                ]);
            }
        } else {
            $code = $request->validate([
                'code' => ['required', 'string', 'size:6'],
            ])['code'];
            $verifiedUser = $this->otpService->verifyOtp($user->email, $code, autoCreate: false);

            if (! $verifiedUser || $verifiedUser->id !== $user->id) {
                throw ValidationException::withMessages([
                    'code' => 'Verifikasi email tidak cocok dengan akun yang sedang digunakan.',
                ]);
            }
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
