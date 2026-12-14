<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TripRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_code',
        'user_id',
        'trip_package_id',
        'participant_name',
        'nik',
        'phone',
        'emergency_name',
        'emergency_phone',
        'amount',
        'pax_count',
        'passengers',
        'status',
        'expires_at',
        'paid_at',
        'refund_status',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'passengers' => 'encrypted:array',
            'pax_count' => 'integer',
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tripPackage(): BelongsTo
    {
        return $this->belongsTo(TripPackage::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Daftar seluruh peserta dalam satu order: peserta utama + tambahan.
     */
    public function passengerList(): array
    {
        $passengers = [[
            'name' => $this->participant_name,
            'nik' => $this->nik,
            'phone' => $this->phone,
            'is_lead' => true,
        ]];

        foreach ($this->passengers ?? [] as $passenger) {
            $passengers[] = [
                'name' => $passenger['name'] ?? '-',
                'nik' => $passenger['nik'] ?? '-',
                'phone' => $passenger['phone'] ?? '-',
                'is_lead' => false,
            ];
        }

        return $passengers;
    }

    public function latestTransaction(): HasOne
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }
}
