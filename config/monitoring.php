<?php

return [
    'enabled' => env('MONITORING_ENABLED', true),

    // Request di atas angka ini dianggap lambat (ms)
    'slow_request_ms' => env('MONITORING_SLOW_MS', 1000),

    // Alarm kalau error 5xx melebihi persen ini dalam 5 menit terakhir
    'error_rate_threshold' => env('MONITORING_ERROR_RATE', 5),

    // Target SLO availability (%)
    'slo_target' => env('MONITORING_SLO', 99.0),

    // Path yang tidak ikut dimonitor (supaya dashboard tidak memonitor dirinya sendiri)
    'exclude_paths' => ['api/metrics*'],

    // Field yang disamarkan di log
    'mask_fields' => ['password', 'password_confirmation', 'token', 'access_token', 'authorization'],
];