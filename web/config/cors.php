<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | API Tripwise memakai Bearer token (Sanctum personal access token), bukan
    | cookie lintas situs. Karena itu origin dibatasi hanya ke domain aplikasi
    | sendiri; aplikasi Android tidak terpengaruh aturan CORS.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', (string) env('APP_URL', 'http://localhost')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    // Token dikirim lewat header Authorization, jadi cookie lintas origin tidak perlu.
    'supports_credentials' => false,

];
