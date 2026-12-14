<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TripRegistration;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Buat Snap token untuk pembayaran pendaftaran.
     */
    public function pay(Request $request, TripRegistration $registration): JsonResponse
    {
        if ($registration->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        try {
            $paymentMethod = $request->input('payment_method');
            if (! empty($paymentMethod) && ! in_array($paymentMethod, ['qris', 'va_bca', 'va_bni', 'gopay', 'credit_card'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Metode pembayaran tidak valid.',
                ], 422);
            }

            if ($registration->status === 'menunggu_bayar' && $registration->expires_at?->isPast()) {
                $registration->update(['status' => 'kadaluarsa']);

                return response()->json([
                    'success' => false,
                    'message' => 'Waktu pembayaran telah habis. Silakan daftar ulang untuk trip ini.',
                ], 422);
            }

            $paymentData = $this->paymentService->createSnapToken($registration, $paymentMethod);

            return response()->json([
                'success' => true,
                'message' => 'Snap token berhasil dibuat.',
                'data' => $paymentData,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Webhook notification callback dari Midtrans.
     */
    public function callback(Request $request): JsonResponse
    {
        try {
            $status = $this->paymentService->handleCallback($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Notification handled: '.$status,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Tombol sinkronisasi manual status pembayaran dari Midtrans (FR-PAY-08).
     */
    public function checkPayment(Request $request, TripRegistration $registration): JsonResponse
    {
        if ($registration->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        if ($registration->status === 'menunggu_bayar' && $registration->expires_at?->isPast()) {
            $registration->update(['status' => 'kadaluarsa']);

            return response()->json([
                'success' => true,
                'message' => 'Waktu pembayaran telah habis. Slot Anda telah dilepas.',
                'data' => ['status' => 'kadaluarsa'],
            ]);
        }

        $result = $this->paymentService->syncStatus($registration);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'status' => $result['status'],
            ],
        ]);
    }
}
