<?php

namespace App\Services;

use App\Models\TourGuide;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use Illuminate\Database\Eloquent\Builder;

class TripService
{
    /**
     * Hitung sisa slot untuk suatu paket trip sesuai FR-REG-03.
     * Sisa slot = kuota − (pendaftaran 'terdaftar' + pendaftaran 'menunggu_bayar' yang belum lewat expires_at + 5 menit masa tenggang).
     */
    public function getAvailableSlots(TripPackage $trip): int
    {
        return $this->getSlotSummary($trip)['available'];
    }

    /**
     * Ringkasan slot trip:
     * - paid  : pendaftaran yang sudah lunas/terdaftar (pax terisi)
     * - held  : pendaftaran menunggu bayar yang masih aktif (slot ditahan)
     * - available: kuota yang masih bisa dipesan (paid + held sudah dikurangi)
     *
     * Slot pending tetap dihitung sebagai "held" agar tidak terjadi overbooking,
     * tetapi tidak boleh dihitung sebagai pax terisi di admin.
     */
    public function getSlotSummary(TripPackage $trip): array
    {
        $gracePeriod = now()->subMinutes(5);

        $registrations = TripRegistration::where('trip_package_id', $trip->id)
            ->where(function (Builder $query) use ($gracePeriod) {
                $query->where('status', 'terdaftar')
                    ->orWhere(function (Builder $subQuery) use ($gracePeriod) {
                        $subQuery->where('status', 'menunggu_bayar')
                            ->where(function (Builder $q) use ($gracePeriod) {
                                $q->whereNull('expires_at')
                                    ->orWhere('expires_at', '>=', $gracePeriod);
                            });
                    });
            })
            ->get(['status']);

        $paid = $registrations->where('status', 'terdaftar')->count();
        $held = $registrations->where('status', 'menunggu_bayar')->count();

        return [
            'paid' => $paid,
            'held' => $held,
            'available' => max(0, (int) $trip->quota - $paid - $held),
        ];
    }

    /**
     * Otomasi sinkronisasi status trip berdasarkan tanggal (departure_date & return_date).
     * - 'dibuka' -> 'berlangsung' jika sekarang berada di antara waktu berangkat dan waktu pulang.
     * - 'berlangsung'/'dibuka' -> 'selesai' jika sekarang sudah melewati waktu pulang.
     * Jam kosong memakai fallback 00:00:00 (berangkat) dan 23:59:59 (pulang).
     */
    public function syncTripStatuses(): void
    {
        $now = now();
        $today = $now->toDateString();

        // 1. Ubah yang sudah masuk masa berlangsung (tanggal + jam).
        TripPackage::where('status', 'dibuka')
            ->whereDate('departure_date', '<=', $today)
            ->get()
            ->each(function (TripPackage $trip) use ($now) {
                if ($trip->departure_at && $trip->return_at
                    && $trip->departure_at->lte($now)
                    && $trip->return_at->gt($now)) {
                    $trip->update(['status' => 'berlangsung']);
                }
            });

        // 2. Ubah yang sudah melewati waktu pulang menjadi selesai.
        TripPackage::whereIn('status', ['dibuka', 'berlangsung'])
            ->whereDate('return_date', '<=', $today)
            ->get()
            ->each(function (TripPackage $trip) use ($now) {
                if ($trip->return_at && $trip->return_at->lte($now)) {
                    $trip->update(['status' => 'selesai']);
                }
            });

        // 3. Sinkronkan status Tour Guide secara otomatis
        // a. Pemandu yang punya trip 'berlangsung' -> ubah jadi 'bertugas' (kecuali sedang cuti_nonaktif)
        $activeGuideIds = TripPackage::where('status', 'berlangsung')
            ->whereNotNull('tour_guide_id')
            ->pluck('tour_guide_id')
            ->unique();

        TourGuide::whereIn('id', $activeGuideIds)
            ->where('status', '!=', 'cuti_nonaktif')
            ->update(['status' => 'bertugas']);

        // b. Pemandu yang sebelumnya 'bertugas' tetapi tidak ada trip 'berlangsung' lagi -> kembalikan jadi 'tersedia'
        TourGuide::where('status', 'bertugas')
            ->whereNotIn('id', $activeGuideIds)
            ->update(['status' => 'tersedia']);
    }

    /**
     * Mengambil daftar trip untuk katalog publik (published, dibuka, belum berangkat).
     */
    public function getCatalogTrips(?int $categoryId = null, ?string $search = null)
    {
        $this->syncTripStatuses();

        $query = TripPackage::query()
            ->published()
            ->open()
            ->with('category')
            ->orderBy('departure_date', 'asc');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        return $query->get()->map(function (TripPackage $trip) {
            $trip->available_slots = $this->getAvailableSlots($trip);

            return $trip;
        });
    }

    /**
     * Membatalkan trip dan menandai pendaftaran terdaftar menjadi perlu_refund.
     */
    public function cancelTrip(TripPackage $trip): void
    {
        $trip->update(['status' => 'dibatalkan']);

        // Tandai semua yang sudah terdaftar menjadi perlu_refund
        TripRegistration::where('trip_package_id', $trip->id)
            ->where('status', 'terdaftar')
            ->update(['refund_status' => 'perlu_refund']);

        // Pendaftaran menunggu bayar langsung batalkan
        TripRegistration::where('trip_package_id', $trip->id)
            ->where('status', 'menunggu_bayar')
            ->update(['status' => 'dibatalkan']);
    }
}
