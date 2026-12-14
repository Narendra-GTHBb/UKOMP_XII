<?php

namespace App\Services;

use App\Models\TripRegistration;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

/**
 * Pembuat QR code untuk e-tiket peserta.
 *
 * Isi QR adalah URL verifikasi tiket yang ditandatangani HMAC memakai APP_KEY,
 * sehingga petugas di titik kumpul bisa memindai tiket dan memastikan tiket
 * itu asli tanpa perlu login admin. Data sensitif (NIK, nomor HP) tidak ikut
 * ditampilkan pada halaman verifikasi.
 *
 * Output berupa SVG (pure PHP, tanpa butuh ekstensi GD/Imagick).
 */
class TicketQrService
{
    /** Panjang tanda tangan yang dipakai di URL. */
    private const SIGNATURE_LENGTH = 24;

    /**
     * Tanda tangan HMAC untuk satu kode pendaftaran.
     */
    public function signature(string $registrationCode): string
    {
        $key = (string) config('app.key');

        return substr(hash_hmac('sha256', 'ticket|'.$registrationCode, $key), 0, self::SIGNATURE_LENGTH);
    }

    /**
     * URL publik verifikasi tiket (ini yang di-encode ke dalam QR).
     */
    public function verificationUrl(TripRegistration $registration): string
    {
        return route('tickets.verify', [
            'code' => $registration->registration_code,
            'sig' => $this->signature($registration->registration_code),
        ]);
    }

    /**
     * Validasi tanda tangan dari URL (perbandingan waktu-konstan).
     */
    public function isValidSignature(string $registrationCode, string $signature): bool
    {
        return hash_equals($this->signature($registrationCode), $signature);
    }

    /**
     * Render QR code sebagai string SVG.
     *
     * @param  string  $content  Isi QR (biasanya URL verifikasi).
     * @param  int  $size  Ukuran sisi dalam piksel.
     * @param  int  $margin  Quiet zone dalam modul.
     */
    public function svg(string $content, int $size = 220, int $margin = 1): string
    {
        try {
            $renderer = new ImageRenderer(
                new RendererStyle($size, $margin),
                new SvgImageBackEnd(),
            );

            $svg = (new Writer($renderer))->writeString($content);

            // Buang prolog XML agar SVG aman disisipkan langsung di dalam HTML.
            return trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg);
        } catch (Throwable $e) {
            report($e);

            return '';
        }
    }

    /**
     * QR untuk sebuah pendaftaran, siap ditampilkan di Blade dengan {!! !!}.
     */
    public function svgForRegistration(TripRegistration $registration, int $size = 220): string
    {
        return $this->svg($this->verificationUrl($registration), $size);
    }
}
