<?php

namespace App\Http\Controllers;

use App\Models\TripRegistration;
use App\Services\TicketQrService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman publik verifikasi e-tiket.
 *
 * Dibuka lewat hasil pindai QR di titik kumpul. URL wajib membawa tanda
 * tangan HMAC yang sah, jadi kode tiket tidak bisa ditebak sembarangan.
 */
class PublicTicketController extends Controller
{
    public function __construct(
        protected TicketQrService $qrService,
    ) {}

    public function verify(string $code, Request $request): View
    {
        $sig = (string) $request->query('sig', '');

        abort_unless($this->qrService->isValidSignature($code, $sig), 404);

        $registration = TripRegistration::with([
            'tripPackage.category',
            'tripPackage.tourGuide',
        ])->where('registration_code', $code)->firstOrFail();

        return view('public.ticket-verify', [
            'registration' => $registration,
            'trip' => $registration->tripPackage,
            'isValid' => $registration->status === 'terdaftar',
        ]);
    }
}
