<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_registration_id',
        'midtrans_order_id',
        'snap_token',
        'gross_amount',
        'payment_method',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function tripRegistration(): BelongsTo
    {
        return $this->belongsTo(TripRegistration::class);
    }
}
