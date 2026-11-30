<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TripPackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $coverImageUrl = null;
        if ($this->cover_image) {
            $coverImageUrl = str_starts_with($this->cover_image, 'http')
                ? $this->cover_image
                : url(Storage::url($this->cover_image));
        }

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'title' => $this->title,
            'slug' => $this->slug,
            'destination' => $this->destination,
            'description' => $this->description,
            'itinerary' => $this->itinerary,
            'departure_date' => $this->departure_date?->toDateString(),
            'departure_time' => $this->departure_time,
            'departure_at' => $this->departure_at?->toIso8601String(),
            'return_date' => $this->return_date?->toDateString(),
            'return_time' => $this->return_time,
            'return_at' => $this->return_at?->toIso8601String(),
            'timeline_status' => $this->timeline_status,
            'timeline_label' => $this->timeline_label,
            'duration' => $this->duration,
            'price' => (float) $this->price,
            'quota' => (int) $this->quota,
            'available_slots' => isset($this->available_slots) ? (int) $this->available_slots : null,
            'cover_image' => $coverImageUrl,
            'meeting_point' => $this->meeting_point,
            'meeting_time' => $this->meeting_time,
            'bring_list' => $this->bring_list,
            'pic_name' => $this->pic_name,
            'pic_phone' => $this->pic_phone,
            'tour_guide' => $this->whenLoaded('tourGuide', fn () => $this->tourGuide ? [
                'name' => $this->tourGuide->name,
                'phone' => $this->tourGuide->phone,
                'license_number' => $this->tourGuide->license_number,
            ] : null),
            'whatsapp_group_link' => $this->when(
                $request->user() && $this->registrations()->where('user_id', $request->user()->id)->where('status', 'terdaftar')->exists(),
                $this->whatsapp_group_link
            ),
            'status' => $this->status,
            'is_published' => $this->is_published,
        ];
    }
}
