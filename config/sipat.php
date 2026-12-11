<?php

return [

    'mode' => env('SIPAT_MODE', 'full'),

    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'throttle' => [
        'pendaftaran' => env('THROTTLE_PENDAFTARAN', 20),
        'status' => env('THROTTLE_STATUS', 120),
        'status_halaman' => env('THROTTLE_STATUS_HALAMAN', 30),
        'login' => env('THROTTLE_PASIEN_LOGIN', 10),
        'login_ip' => env('THROTTLE_PASIEN_LOGIN_IP', 20),
        'booking' => env('THROTTLE_BOOKING', 10),
    ],

    'status_mask' => env('SIPAT_STATUS_MASK', true),

    'satu_antrean_per_hari' => env('SIPAT_SATU_ANTREAN_PER_HARI', true),

    'security_headers' => env('SIPAT_SECURITY_HEADERS', true),

    'privacy_consent' => env('SIPAT_PRIVACY_CONSENT', true),

    'backup_encrypt' => env('SIPAT_BACKUP_ENCRYPT', false),

    'backup_passphrase' => env('SIPAT_BACKUP_PASSPHRASE'),

    'backup_openssl_binary' => env('BACKUP_OPENSSL_BINARY', 'openssl'),

];
