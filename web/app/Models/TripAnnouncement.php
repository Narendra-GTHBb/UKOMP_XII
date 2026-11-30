<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripAnnouncement extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_package_id',
        'title',
        'body',
        'created_by',
    ];

    public function tripPackage(): BelongsTo
    {
        return $this->belongsTo(TripPackage::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
