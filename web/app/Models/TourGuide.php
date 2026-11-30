<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
