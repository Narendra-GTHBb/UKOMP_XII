<?php

namespace App\Services;

use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use App\Rules\Nik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public const MAX_PAX = 6;

    public function __construct(
        protected TripService $tripService,
        protected ActivityLogService $activityLog,
    ) {}

    /**
     * Tandai pendaftaran yang sudah melewati batas bayar sebagai kadaluarsa.
     * Slot otomatis dilepas oleh TripService setelah masa tenggang.
     */
    public function expireIfOverdue(TripRegistration $registration): bool
    {
        if ($registration->status !== 'menunggu_bayar') {
            return false;
        }

        if (! $registration->expires_at || $registration->expires_at->isFuture()) {
            return false;
        }

        $affected = TripRegistration::where('id', $registration->id)
            ->where('status', 'menunggu_bayar')
            ->update(['status' => 'kadaluarsa']);

        if ($affected > 0) {
            $registration->refresh();

            return true;
        }

        return false;
    }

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

            // Bersihkan pendaftaran lama yang sudah lewat batas bayar agar
            // tidak menghalangi pendaftaran baru dan tidak menahan slot.
            TripRegistration::where('user_id', $user->id)
                ->where('trip_package_id', $trip->id)
                ->where('status', 'menunggu_bayar')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', now())
                ->update(['status' => 'kadaluarsa']);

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

            // Multi-pax: peserta utama + peserta tambahan.
            $paxCount = (int) ($data['pax_count'] ?? 1);
            $additionalPassengers = array_values($data['passengers'] ?? []);

            if ($paxCount < 1 || $paxCount > self::MAX_PAX) {
                throw ValidationException::withMessages([
                    'pax_count' => 'Jumlah peserta harus antara 1 sampai '.self::MAX_PAX.'.',
                ]);
            }

            if (count($additionalPassengers) !== $paxCount - 1) {
                throw ValidationException::withMessages([
                    'passengers' => 'Jumlah data peserta tambahan harus '.($paxCount - 1).' orang.',
                ]);
            }

            $additionalPassengers = array_map(function (array $passenger): array {
                return [
                    'name' => trim((string) ($passenger['name'] ?? '')),
                    'nik' => trim((string) ($passenger['nik'] ?? '')),
                    'phone' => trim((string) ($passenger['phone'] ?? '')),
                ];
            }, $additionalPassengers);

            foreach ($additionalPassengers as $index => $passenger) {
                $number = $index + 2;

                if ($passenger['name'] === '' || ! Nik::isValid($passenger['nik'])) {
                    throw ValidationException::withMessages([
                        "passengers.{$index}.nik" => "NIK peserta {$number} tidak valid. Gunakan 16 digit NIK dengan tanggal lahir yang benar.",
                    ]);
                }

                if (strlen($passenger['phone']) < 9 || strlen($passenger['phone']) > 20) {
                    throw ValidationException::withMessages([
                        "passengers.{$index}.phone" => "Nomor HP peserta {$number} tidak valid.",
                    ]);
                }
            }

            // NIK tidak boleh ganda dalam satu order maupun pada trip yang sama.
            $niks = [trim((string) $data['nik'])];
            foreach ($additionalPassengers as $passenger) {
                if (in_array($passenger['nik'], $niks, true)) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK peserta tidak boleh sama dalam satu pesanan.',
                    ]);
                }
                $niks[] = $passenger['nik'];
            }

            $activeRegistrations = TripRegistration::where('trip_package_id', $trip->id)
                ->whereIn('status', ['terdaftar', 'menunggu_bayar'])
                ->get();

            foreach ($activeRegistrations as $activeRegistration) {
                foreach ($activeRegistration->passengerList() as $existingPassenger) {
                    if (in_array($existingPassenger['nik'], $niks, true)) {
                        throw ValidationException::withMessages([
                            'nik' => 'Salah satu NIK sudah terdaftar pada trip ini.',
                        ]);
                    }
                }
            }

            // Hitung sisa slot saat ini (dalam satuan kursi/pax)
            $availableSlots = $this->tripService->getAvailableSlots($trip);
            if ($availableSlots < $paxCount) {
                throw ValidationException::withMessages([
                    'trip_package_id' => $availableSlots <= 0
                        ? 'Maaf, kuota untuk paket trip ini sudah penuh.'
                        : "Sisa kuota hanya {$availableSlots} kursi, tidak cukup untuk {$paxCount} peserta.",
                ]);
            }

            // Buat pendaftaran baru (amount = harga trip x jumlah peserta)
            return TripRegistration::create([
                'registration_code' => $this->generateRegistrationCode(),
                'user_id' => $user->id,
                'trip_package_id' => $trip->id,
                'participant_name' => $data['participant_name'],
                'nik' => $data['nik'],
                'phone' => $data['phone'],
                'emergency_name' => $data['emergency_name'],
                'emergency_phone' => $data['emergency_phone'],
                'pax_count' => $paxCount,
                'passengers' => $additionalPassengers,
                'amount' => (float) $trip->price * $paxCount,
                'status' => 'menunggu_bayar',
                'expires_at' => now()->addMinutes(60), // Jendela pembayaran 60 menit
            ]);
        });
    }

    /**
     * Pendaftaran manual oleh admin (peserta offline/DP).
     * Peserta tanpa akun dibuatkan akun placeholder nonaktif agar tidak bisa login.
     */
    public function createManualRegistration(TripPackage $trip, array $data): TripRegistration
    {
        return DB::transaction(function () use ($trip, $data) {
            $lockedTrip = TripPackage::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $status = $data['status'];
            $isActive = in_array($status, ['terdaftar', 'menunggu_bayar'], true);

            if ($isActive && $this->tripService->getAvailableSlots($lockedTrip) <= 0) {
                throw ValidationException::withMessages([
                    'status' => 'Kuota trip sudah penuh. Tambahkan peserta sebagai dibatalkan atau perbesar kuota terlebih dahulu.',
                ]);
            }

            $code = $this->generateRegistrationCode();

            $user = User::create([
                'name' => $data['participant_name'],
                'email' => strtolower($code).'@offline.tripwise.local',
                'password' => Str::random(32),
                'phone' => $data['phone'],
                'role' => 'user',
                'is_active' => false,
            ]);

            return TripRegistration::create([
                'registration_code' => $code,
                'user_id' => $user->id,
                'trip_package_id' => $lockedTrip->id,
                'participant_name' => $data['participant_name'],
                'nik' => $data['nik'],
                'phone' => $data['phone'],
                'emergency_name' => $data['emergency_name'],
                'emergency_phone' => $data['emergency_phone'],
                'amount' => $data['amount'],
                'status' => $status,
                'expires_at' => $status === 'menunggu_bayar' ? now()->addMinutes(60) : null,
                'paid_at' => $status === 'terdaftar' ? now() : null,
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

        $this->activityLog->record(
            'registration.cancelled',
            "Pendaftaran {$registration->registration_code} dibatalkan oleh peserta.",
            $registration,
            $userId
        );
    }
}
