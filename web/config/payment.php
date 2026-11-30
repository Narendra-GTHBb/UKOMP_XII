<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulasi Pembayaran Manual (Demo Lokal)
    |--------------------------------------------------------------------------
    |
    | Rute simulasi pembayaran hanya untuk demo lokal/otomatisasi tes.
    | Default NONAKTIF dan selalu ditolak pada environment production.
    | Aktifkan hanya sementara di mesin lokal dengan:
    |   PAYMENT_SIMULATION_ENABLED=true
    |
    */

    'simulation_enabled' => env('PAYMENT_SIMULATION_ENABLED', false),

];
