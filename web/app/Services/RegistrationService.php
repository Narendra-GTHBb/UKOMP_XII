<?php

namespace App\Services;

use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        protected TripService $tripService
    ) {}

    /**
     * Generate kode pendaftaran unik: OT-YYYYMMDD-XXXX
     */
    public function generateRegistrationCode(): string
    {
        $datePrefix = 'OT-'.now()->format('Ymd').'-';
        $latest = TripRegistration::where('registration_code', 'like', "{$datePrefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            $lastNumber = (int) substr($latest->registration_code, -4);
            $nextNumber = str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }

        return $datePrefix.$nextNumber;
    }

    /**
     * Buat pendaftaran baru dalam database transaction dengan lock trip package.
     */
    public function createRegistration(User $user, array $data): TripRegistration
    {
        return DB::transaction(function () use ($user, $data) {
            // Lock baris trip package untuk mencegah rebutan slot (race condition)
            $trip = TripPackage::where('id', $data['trip_package_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Validasi status trip
            if ($trip->status !== 'dibuka' || $trip->departure_at?->lte(now())) {
                throw ValidationException::withMessages([
                    'trip_package_id' => 'Pendaftaran untuk trip ini sudah ditutup atau telah berangkat.',
                ]);
            }

            // Cek duplikasi pendaftaran aktif oleh user yang sama pada trip ini
            $hasActiveRegistration = TripRegistration::where('user_id', $user->id)
                ->where('trip_package_id', $trip->id)
                ->whereIn('status', ['menunggu_bayar', 'terdaftar'])
                ->exists();

            if ($hasActiveRegistration) {
                throw ValidationException::withMessages([
                    'trip_package_id' => 'Anda sudah memiliki pendaftaran aktif untuk paket trip ini.',
                ]);
            }

            // Hitung sisa slot saat ini
            $availableSlots = $this->tripService->getAvailableSlots($trip);
            if ($availableSlots <= 0) {
                throw ValidationException::withMessages([
                    'trip_package_id' => 'Maaf, kuota untuk paket trip ini sudah penuh.',
                ]);
            }

            // Buat pendaftaran baru
            return TripRegistration::create([
                'registration_code' => $this->generateRegistrationCode(),
                'user_id' => $user->id,
                'trip_package_id' => $trip->id,
                'participant_name' => $data['participant_name'],
                'nik' => $data['nik'],
                'phone' => $data['phone'],
                'emergency_name' => $data['emergency_name'],
                'emergency_phone' => $data['emergency_phone'],
                'amount' => $trip->price,
                'status' => 'menunggu_bayar',
                'expires_at' => now()->addMinutes(60), // Jendela pembayaran 60 menit
            ]);
        });
    }

    /**
     * Membatalkan pendaftaran jika masih dalam status 'menunggu_bayar'.
     */
    public function cancelRegistration(TripRegistration $registration, int $userId): void
    {
        if ($registration->user_id !== $userId) {
            throw ValidationException::withMessages([
                'registration' => 'Anda tidak berhak membatalkan pendaftaran ini.',
            ]);
        }

        if ($registration->status !== 'menunggu_bayar') {
            throw ValidationException::withMessages([
                'registration' => 'Hanya pendaftaran yang berstatus menunggu pembayaran yang dapat dibatalkan.',
            ]);
        }

        $registration->update([
            'status' => 'dibatalkan',
        ]);
    }
}
