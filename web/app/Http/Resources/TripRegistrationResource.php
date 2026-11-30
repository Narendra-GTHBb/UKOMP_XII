<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripRegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_code' => $this->registration_code,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'trip_package_id' => $this->trip_package_id,
            'trip_package' => new TripPackageResource($this->whenLoaded('tripPackage')),
            'participant_name' => $this->participant_name,
            'phone' => $this->phone,
            'emergency_name' => $this->emergency_name,
            'emergency_phone' => $this->emergency_phone,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'refund_status' => $this->refund_status,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
