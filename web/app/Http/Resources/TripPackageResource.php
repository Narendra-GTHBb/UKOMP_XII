<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TripPackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $coverImageUrl = $this->cover_image
            ? $this->imageUrl($this->cover_image, $request)
            : null;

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
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $this->imageUrl($image->path, $request),
                'sort_order' => $image->sort_order,
            ])->values()),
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

    /**
     * URL absolut untuk file gambar, memakai host dari request agar tetap
     * benar saat diakses dari emulator/HP Android (mis. 10.0.2.2:8765).
     */
    private function imageUrl(string $path, Request $request): string
    {
        return str_starts_with($path, 'http')
            ? $path
            : $request->getSchemeAndHttpHost().Storage::url($path);
    }
}
