<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class PaymentService
{
    public function __construct(
        protected TripService $tripService
    ) {
        Config::$serverKey = config('midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        Config::$clientKey = config('midtrans.client_key', env('MIDTRANS_CLIENT_KEY', ''));
        Config::$isProduction = (bool) config('midtrans.is_production', env('MIDTRANS_IS_PRODUCTION', false));
        Config::$isSanitized = true;
        Config::$is3ds = true;
        Config::$overrideNotifUrl = config('midtrans.notification_url', env('MIDTRANS_NOTIFICATION_URL', ''));
    }

    /**
     * Buat Snap token baru untuk pendaftaran trip.
     */
    public function createSnapToken(TripRegistration $registration, ?string $paymentMethod = null): array
    {
        if ($registration->status !== 'menunggu_bayar') {
            throw new \RuntimeException('Pembayaran hanya dapat dilakukan untuk pendaftaran berstatus menunggu pembayaran.');
        }

        // Midtrans order_id dibuat unik per percobaan (registration_code + timestamp)
        $orderId = $registration->registration_code.'-'.time();
        $grossAmount = (int) $registration->amount;

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $registration->participant_name,
                'email' => $registration->user->email,
                'phone' => $registration->phone,
            ],
            'item_details' => [
                [
                    'id' => (string) $registration->trip_package_id,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_strimwidth($registration->tripPackage->title, 0, 45, '...'),
                ],
            ],
            'expiry' => [
                'unit' => 'minute',
                'duration' => 60,
            ],
        ];

        $notificationUrl = config('midtrans.notification_url', env('MIDTRANS_NOTIFICATION_URL'));
        if (! empty($notificationUrl)) {
            $params['override_notification_urls'] = [$notificationUrl];
        }

        // Jika user memilih metode spesifik, kunci Snap langsung ke metode tersebut
        if ($paymentMethod) {
            $mappedPayment = match ($paymentMethod) {
                'qris' => ['qris', 'gopay'],
                'va_bca' => ['bca_va'],
                'va_bni' => ['bni_va'],
                'gopay' => ['gopay', 'shopeepay'],
                'credit_card' => ['credit_card'],
                default => null,
            };

            if ($mappedPayment) {
                $params['enabled_payments'] = $mappedPayment;
            }
        }

        $snapResponse = Snap::createTransaction($params);
        $token = $snapResponse->token;
        $redirectUrl = $snapResponse->redirect_url ?? "https://app.sandbox.midtrans.com/snap/v2/vtweb/{$token}";

        // Simpan percobaan transaksi
        Transaction::create([
            'trip_registration_id' => $registration->id,
            'midtrans_order_id' => $orderId,
            'snap_token' => $token,
            'gross_amount' => $grossAmount,
            'status' => 'pending',
        ]);

        return [
            'snap_token' => $token,
            'redirect_url' => $redirectUrl,
            'order_id' => $orderId,
        ];
    }

    /**
     * Validasi signature key Midtrans (SHA-512: order_id + status_code + gross_amount + server_key).
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Menangani webhook callback dari Midtrans secara idempoten.
     *
     * Sumber kebenaran status HANYA payload yang signature-nya valid, atau
     * (jika signature gagal) respons terautentikasi dari Midtrans Status API.
     * Payload pemanggil tidak pernah dipakai untuk mengubah booking bila
     * signature-nya tidak valid.
     */
    public function handleCallback(array $payload): string
    {
        $orderId = (string) ($payload['order_id'] ?? '');

        if ($orderId === '') {
            throw new \RuntimeException('Payload tidak lengkap.');
        }

        $transaction = Transaction::where('midtrans_order_id', $orderId)->first();
        $registration = $transaction
            ? $transaction->tripRegistration
            : $this->findRegistrationByOrderId($orderId);

        if (! $registration) {
            throw new \RuntimeException('Order ID tidak dikenal.');
        }

        $notification = $this->resolveTrustedNotification($payload, $orderId);

        $notificationOrderId = (string) ($notification['order_id'] ?? '');
        if ($notificationOrderId === '' || ! hash_equals($orderId, $notificationOrderId)) {
            throw new \RuntimeException('Order ID tidak cocok dengan sumber status terverifikasi.');
        }

        $this->assertAmountMatches($transaction, $registration, (string) ($notification['gross_amount'] ?? ''));

        $transactionStatus = (string) ($notification['transaction_status'] ?? '');
        if ($transactionStatus === '') {
            throw new \RuntimeException('Status transaksi tidak tersedia pada sumber terverifikasi.');
        }

        $fraudStatus = (string) ($notification['fraud_status'] ?? 'accept');
        $paymentType = $notification['payment_type'] ?? null;

        // Proses perubahan status
        return $this->processStatusUpdate($registration, $transaction, $transactionStatus, $fraudStatus, $paymentType);
    }

    /**
     * Ambil status yang boleh dipercaya untuk callback.
     */
    protected function resolveTrustedNotification(array $payload, string $orderId): array
    {
        if ($this->verifySignature($payload)) {
            return $payload;
        }

        // Signature tidak cocok: jangan percaya payload. Ambil status langsung
        // dari Midtrans Status API dan gunakan respons itu sebagai sumber kebenaran.
        $remote = $this->fetchRemoteStatus($orderId);

        if ($remote === null) {
            throw new \RuntimeException('Signature key tidak valid.');
        }

        $remoteOrderId = (string) ($remote['order_id'] ?? '');
        if ($remoteOrderId === '' || ! hash_equals($orderId, $remoteOrderId)) {
            throw new \RuntimeException('Signature key tidak valid.');
        }

        $statusCode = (string) ($remote['status_code'] ?? '');
        if ($statusCode !== '' && ! in_array($statusCode, ['200', '201'], true)) {
            throw new \RuntimeException('Signature key tidak valid.');
        }

        if (empty($remote['transaction_status'])) {
            throw new \RuntimeException('Status transaksi tidak tersedia pada sumber terverifikasi.');
        }

        return $remote;
    }

    /**
     * Panggil Midtrans Status API. Dipisah agar mudah dimock pada tes.
     */
    protected function fetchRemoteStatus(string $orderId): ?array
    {
        try {
            $status = MidtransTransaction::status($orderId);
            $data = (array) $status;

            return empty($data) ? null : $data;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Cari pendaftaran dari order_id lama yang belum memiliki baris transaksi.
     * Format order: {registration_code}-{timestamp}.
     */
    protected function findRegistrationByOrderId(string $orderId): ?TripRegistration
    {
        $code = explode('-', $orderId);
        array_pop($code);
        $regCode = implode('-', $code);

        if ($regCode === '') {
            return null;
        }

        return TripRegistration::where('registration_code', $regCode)->first();
    }

    /**
     * Pastikan nominal dari sumber terverifikasi sama dengan nominal lokal.
     */
    protected function assertAmountMatches(?Transaction $transaction, TripRegistration $registration, string $grossAmount): void
    {
        if (! is_numeric($grossAmount)) {
            throw new \RuntimeException('Nominal transaksi tidak tersedia pada sumber terverifikasi.');
        }

        $expectedAmount = $transaction
            ? (int) round((float) $transaction->gross_amount)
            : (int) round((float) $registration->amount);
        $actualAmount = (int) round((float) $grossAmount);

        if ($expectedAmount <= 0 || $actualAmount !== $expectedAmount) {
            throw new \RuntimeException('Nominal transaksi tidak cocok.');
        }
    }

    /**
     * Sinkronisasi status dari API Midtrans secara manual (fallback tombol Cek Status).
     */
    public function syncStatus(TripRegistration $registration): array
    {
        $latestTx = $registration->latestTransaction;
        if (! $latestTx) {
            return [
                'status' => $registration->status,
                'message' => 'Belum ada transaksi pembayaran yang dibuat.',
            ];
        }

        try {
            $statusObj = MidtransTransaction::status($latestTx->midtrans_order_id);
            $statusData = (array) $statusObj;

            $orderId = (string) ($statusData['order_id'] ?? '');
            if ($orderId === '' || ! hash_equals((string) $latestTx->midtrans_order_id, $orderId)) {
                throw new \RuntimeException('Order ID dari Midtrans tidak cocok.');
            }

            $this->assertAmountMatches($latestTx, $registration, (string) ($statusData['gross_amount'] ?? ''));

            $this->processStatusUpdate(
                $registration,
                $latestTx,
                $statusData['transaction_status'] ?? 'pending',
                $statusData['fraud_status'] ?? 'accept',
                $statusData['payment_type'] ?? null
            );

            $registration->refresh();

            return [
                'status' => $registration->status,
                'message' => 'Status pembayaran berhasil disinkronisasi.',
            ];
        } catch (\Throwable $e) {
            return [
                'status' => $registration->status,
                'message' => 'Gagal mengambil status dari Midtrans: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Logika update status pendaftaran & penanganan pembayaran terlambat (FR-PAY-07).
     */
    protected function processStatusUpdate(
        TripRegistration $registration,
        ?Transaction $transaction,
        string $transactionStatus,
        string $fraudStatus = 'accept',
        ?string $paymentType = null
    ): string {
        return DB::transaction(function () use ($registration, $transaction, $transactionStatus, $fraudStatus, $paymentType) {
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept';

            // Callback datang tidak berurutan: jangan turunkan transaksi/booking
            // yang sudah lunas hanya karena notifikasi pending/expire yang telat.
            $alreadyPaid = $registration->status === 'terdaftar'
                || ($transaction && ($transaction->status === 'settlement' || $transaction->paid_at !== null));

            if (! $isPaid && $alreadyPaid) {
                return 'Already paid';
            }

            if ($transaction) {
                // Kolom status transaksi hanya mengizinkan nilai enum lama.
                // Normalisasi status Midtrans lain (mis. capture+challenge) agar
                // tidak gagal query dan tidak salah menandai lunas.
                $storedStatus = $isPaid ? 'settlement' : match ($transactionStatus) {
                    'expire', 'cancel', 'deny' => $transactionStatus,
                    default => 'pending',
                };

                $transaction->update([
                    'status' => $storedStatus,
                    'payment_method' => $paymentType ?? $transaction->payment_method,
                    'paid_at' => $isPaid ? ($transaction->paid_at ?? now()) : $transaction->paid_at,
                ]);
            }

            if ($isPaid) {
                // Idempoten: jika sudah terdaftar, jangan diproses ulang
                if ($registration->status === 'terdaftar') {
                    return 'Already registered';
                }

                // Penanganan FR-PAY-07: Pembayaran terlambat jika status sudah kadaluarsa/dibatalkan
                if (in_array($registration->status, ['kadaluarsa', 'dibatalkan'], true)) {
                    $trip = TripPackage::where('id', $registration->trip_package_id)->lockForUpdate()->first();
                    $slots = $this->tripService->getAvailableSlots($trip);

                    if ($trip->status === 'dibuka' && $slots > 0) {
                        // Slot masih ada, pulihkan jadi terdaftar
                        $registration->update([
                            'status' => 'terdaftar',
                            'paid_at' => now(),
                            'refund_status' => null,
                        ]);

                        return 'Recovered to registered';
                    } else {
                        // Slot habis atau trip sudah tidak dibuka, tandai perlu_refund
                        $registration->update([
                            'paid_at' => now(),
                            'refund_status' => 'perlu_refund',
                        ]);

                        return 'Marked as perlu_refund';
                    }
                }

                // Normal: status menunggu_bayar -> terdaftar
                $registration->update([
                    'status' => 'terdaftar',
                    'paid_at' => now(),
                ]);

                return 'Payment settled';
            }

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                if ($registration->status === 'menunggu_bayar') {
                    $newStatus = ($transactionStatus === 'expire') ? 'kadaluarsa' : 'dibatalkan';
                    $registration->update([
                        'status' => $newStatus,
                    ]);
                }

                return 'Payment cancelled/expired';
            }

            return 'Status updated';
        });
    }
}
