<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripRegistrationResource;
use App\Models\TripRegistration;
use App\Rules\Nik;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(
        protected RegistrationService $registrationService
    ) {}

    /**
     * Mendaftar open trip (JSON payload, tanpa upload foto KTP).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'trip_package_id' => ['required', 'exists:trip_packages,id'],
            'participant_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'regex:/^[0-9]{16}$/', new Nik],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'emergency_name' => ['required', 'string', 'max:255'],
            'emergency_phone' => ['required', 'string', 'min:9', 'max:20'],
            'pax_count' => ['nullable', 'integer', 'min:1', 'max:'.RegistrationService::MAX_PAX],
            'passengers' => ['nullable', 'array'],
            'passengers.*.name' => ['required', 'string', 'max:255'],
            'passengers.*.nik' => ['required', 'regex:/^[0-9]{16}$/', new Nik],
            'passengers.*.phone' => ['required', 'string', 'min:9', 'max:20'],
        ], [
            'nik.regex' => 'NIK harus berupa 16 digit angka.',
        ]);

        $registration = $this->registrationService->createRegistration($request->user(), $validated);
        $registration->load(['tripPackage.category', 'tripPackage.tourGuide', 'tripPackage.images']);

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil dibuat. Silakan selesaikan pembayaran.',
            'data' => new TripRegistrationResource($registration),
        ], 201);
    }

    /**
     * Daftar riwayat pendaftaran milik user yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $registrations = TripRegistration::where('user_id', $request->user()->id)
            ->with(['tripPackage.category', 'tripPackage.tourGuide', 'tripPackage.images', 'latestTransaction'])
            ->orderBy('id', 'desc')
            ->get();

        $registrations->each(fn (TripRegistration $registration) => $this->registrationService->expireIfOverdue($registration));

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pendaftaran berhasil diambil.',
            'data' => TripRegistrationResource::collection($registrations),
        ]);
    }

    /**
     * Detail pendaftaran + info koordinasi & link WA jika sudah bayar.
     */
    public function show(Request $request, TripRegistration $registration): JsonResponse
    {
        if ($registration->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        $registration->load(['tripPackage.category', 'tripPackage.tourGuide', 'tripPackage.images', 'latestTransaction']);
        $this->registrationService->expireIfOverdue($registration);

        return response()->json([
            'success' => true,
            'message' => 'Detail pendaftaran berhasil diambil.',
            'data' => new TripRegistrationResource($registration),
        ]);
    }

    /**
     * Batalkan pendaftaran yang masih menunggu pembayaran.
     */
    public function cancel(Request $request, TripRegistration $registration): JsonResponse
    {
        $this->registrationService->cancelRegistration($registration, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil dibatalkan.',
        ]);
    }
}
