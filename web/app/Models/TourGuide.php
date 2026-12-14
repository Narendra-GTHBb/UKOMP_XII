<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TourGuide extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'specialist_area',
        'status',
        'license_number',
        'notes',
    ];

    public function tripPackages(): HasMany
    {
        return $this->hasMany(TripPackage::class);
    }

    public function activeTripsCount(): int
    {
        return $this->tripPackages()->whereIn('status', ['dibuka', 'berlangsung'])->count();
    }

    public function isOnLeave(): bool
    {
        return $this->status === 'cuti_nonaktif';
    }

    /**
     * Trip aktif milik guide ini yang jadwalnya bentrok dengan rentang tanggal
     * yang diberikan. Dipakai untuk validasi ketersediaan tour leader.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, TripPackage>
     */
    public function conflictingTrips(array $data, ?int $excludeTripId = null): Collection
    {
        if (empty($data['departure_date']) || empty($data['return_date'])) {
            return collect();
        }

        $start = Carbon::parse(
            $data['departure_date'].' '.($data['departure_time'] ?? '00:00:00')
        );
        $end = Carbon::parse(
            $data['return_date'].' '.($data['return_time'] ?? '23:59:59')
        );

        return $this->tripPackages()
            ->when($excludeTripId, fn ($query) => $query->where('id', '!=', $excludeTripId))
            ->whereIn('status', ['dibuka', 'berlangsung'])
            ->get()
            ->filter(function (TripPackage $trip) use ($start, $end) {
                if (! $trip->departure_at || ! $trip->return_at) {
                    return false;
                }

                return $start->lte($trip->return_at) && $end->gte($trip->departure_at);
            })
            ->values();
    }

    /**
     * Label ringkas ketersediaan untuk ditampilkan di form admin.
     */
    public function getAvailabilityLabelAttribute(): string
    {
        return match ($this->status) {
            'cuti_nonaktif' => 'Cuti / Nonaktif',
            'bertugas' => 'Sedang bertugas',
            default => 'Tersedia',
        };
    }
}
