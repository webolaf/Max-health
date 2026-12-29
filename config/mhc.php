<?php

return [
    // Force HTTPS scheme for generated URLs and redirect plain HTTP requests.
    'force_https' => (bool) env('FORCE_HTTPS', false),

    // Comma-separated proxy IPs allowed to set X-Forwarded-* headers. Never use "*" unless the
    // server is reachable only through the proxy: clients could otherwise fake their IP address.
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))))),

    'backup' => [
        'disk_path' => storage_path('app/private/backups'),
        'mysqldump_path' => env('MYSQLDUMP_PATH'),
        'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    ],

    // Login protection
    'auth' => [
        'max_attempts' => 5,          // failed attempts before temporary lockout
        'lockout_minutes' => 15,
        'throttle_per_minute' => 10,  // per IP + username
    ],

    'uploads' => [
        'image_max_kb' => 2048,
        'banner_max_kb' => 4096,
        'document_max_kb' => 5120,
        'import_max_kb' => 10240,
    ],

    'order_units' => ['box', 'strip', 'bottle', 'tube', 'packet', 'sachet', 'piece', 'vial', 'carton'],
];
