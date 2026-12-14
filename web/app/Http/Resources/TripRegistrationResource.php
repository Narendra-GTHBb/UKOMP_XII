<?php

namespace App\Http\Resources;

use App\Services\TicketQrService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripRegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // URL verifikasi e-tiket (dipakai untuk QR check-in). Hanya tersedia
        // untuk pendaftaran yang sudah lunas agar QR tidak menyesatkan.
        $qrService = app(TicketQrService::class);
        $hasValidTicket = $this->status === 'terdaftar';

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
            'pax_count' => (int) $this->pax_count,
            'passengers' => collect($this->passengerList())->map(fn (array $passenger) => [
                'name' => $passenger['name'],
                'nik_masked' => $this->maskNik($passenger['nik']),
                'phone' => $passenger['phone'],
                'is_lead' => $passenger['is_lead'],
            ])->values()->all(),
            'status' => $this->status,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'refund_status' => $this->refund_status,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),

            // URL absolut memakai APP_URL (untuk web/produksi).
            'ticket_verify_url' => $hasValidTicket
                ? $qrService->verificationUrl($this->resource)
                : null,
            // Path relatif agar klien (APK) bisa menyusun URL memakai host
            // API-nya sendiri (emulator 10.0.2.2, IP LAN, atau domain).
            'ticket_verify_path' => $hasValidTicket
                ? route('tickets.verify', [
                    'code' => $this->registration_code,
                    'sig' => $qrService->signature($this->registration_code),
                ], absolute: false)
                : null,
        ];
    }

    private function maskNik(string $nik): string
    {
        if (strlen($nik) < 8) {
            return $nik;
        }

        return substr($nik, 0, 4).'****'.substr($nik, -4);
    }
}
