<?php

return [

    'name' => env('APP_NAME', 'Vereinswerk'),

    // Optionaler Zugangsschutz (siehe App\Http\Middleware\AccessKeyGate). Leer = deaktiviert.
    'access_key' => env('APP_ACCESS_KEY'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    // Vertrauenswürdige Reverse-Proxys: "*" oder kommagetrennte IPs/CIDR-Bereiche (siehe AppServiceProvider)
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'timezone' => env('APP_TIMEZONE', 'Europe/Berlin'),

    'locale' => 'de',

    'fallback_locale' => 'en',

    'faker_locale' => 'en_US',

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
