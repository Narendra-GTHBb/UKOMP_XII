<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class TripPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'tour_guide_id',
        'title',
        'slug',
        'destination',
        'description',
        'itinerary',
        'departure_date',
        'departure_time',
        'return_date',
        'return_time',
        'price',
        'quota',
        'cover_image',
        'meeting_point',
        'meeting_time',
        'bring_list',
        'pic_name',
        'pic_phone',
        'whatsapp_group_link',
        'status',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'return_date' => 'date',
            'price' => 'decimal:2',
            'quota' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tourGuide(): BelongsTo
    {
        return $this->belongsTo(TourGuide::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(TripRegistration::class);
    }

    /**
     * Galeri foto tambahan (di luar cover utama).
     */
    public function images(): HasMany
    {
        return $this->hasMany(TripImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(TripAnnouncement::class);
    }

    /**
     * Waktu berangkat lengkap: tanggal + jam berangkat.
     * Fallback ke awal hari agar data lama tanpa jam tetap kompatibel.
     */
    public function getDepartureAtAttribute(): ?Carbon
    {
        if (! $this->departure_date) {
            return null;
        }

        return $this->departure_date
            ->copy()
            ->setTimeFromTimeString($this->departure_time ?: '00:00:00');
    }

    /**
     * Waktu pulang lengkap: tanggal + jam pulang.
     * Fallback ke akhir hari agar data lama tanpa jam tetap kompatibel.
     */
    public function getReturnAtAttribute(): ?Carbon
    {
        if (! $this->return_date) {
            return null;
        }

        return $this->return_date
            ->copy()
            ->setTimeFromTimeString($this->return_time ?: '23:59:59');
    }

    /**
     * Status jadwal yang dihitung saat dibaca (bukan status bisnis admin).
     */
    public function getTimelineStatusAttribute(): string
    {
        if ($this->status === 'dibatalkan') {
            return 'dibatalkan';
        }

        if ($this->status === 'selesai') {
            return 'selesai';
        }

        if (! $this->departure_at || ! $this->return_at) {
            return 'belum_dijadwalkan';
        }

        $now = now();

        if ($now->lt($this->departure_at)) {
            return 'akan_berangkat';
        }

        if ($now->lt($this->return_at)) {
            return 'berlangsung';
        }

        return 'selesai';
    }

    public function getTimelineLabelAttribute(): string
    {
        return match ($this->timeline_status) {
            'akan_berangkat' => 'Akan berangkat',
            'berlangsung' => 'Sedang berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => 'Jadwal belum tersedia',
        };
    }

    public function getDurationAttribute(): string
    {
        if (! $this->departure_date || ! $this->return_date) {
            return '-';
        }

        $days = (int) $this->departure_date->diffInDays($this->return_date) + 1;
        if ($days <= 1) {
            return '1 Hari (PP)';
        }

        $nights = $days - 1;

        return "{$days}H {$nights}M";
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        return $query->where('status', 'dibuka')
            ->where(function (Builder $query) use ($today, $currentTime) {
                $query->whereDate('departure_date', '>', $today)
                    ->orWhere(function (Builder $query) use ($today, $currentTime) {
                        $query->whereDate('departure_date', $today)
                            ->where('departure_time', '>', $currentTime);
                    });
            });
    }
}
