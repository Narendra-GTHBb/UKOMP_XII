<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga rute simulasi pembayaran hanya tersedia pada lokal/tes.
 *
 * Rute tetap terdaftar agar bisa diuji, tetapi permintaan pada production
 * atau saat simulasi dinonaktifkan akan dijawab 404 (seolah rute tidak ada).
 */
class EnsurePaymentSimulationIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::enabled()) {
            abort(404);
        }

        return $next($request);
    }

    public static function enabled(): bool
    {
        return (bool) config('payment.simulation_enabled', false)
            && ! app()->isProduction();
    }
}
