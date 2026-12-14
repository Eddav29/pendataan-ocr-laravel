<?php

declare(strict_types=1);

return [
    'url' => env('OCR_SERVICE_URL'),
    'service_key' => env('OCR_SERVICE_KEY'),
    'timeout' => max(1, (int) env('OCR_TIMEOUT', 60)),
    'connect_timeout' => 5,
    'retries' => (int) env('OCR_RETRIES', 1),
    'retry_delay_ms' => (int) env('OCR_RETRY_DELAY_MS', 1000),
    'min_confidence' => 0.60,
    'max_upload_bytes' => 5 * 1024 * 1024,
    'min_long_side' => 800,
    'min_short_side' => 500,
    'max_pixels' => 20_000_000,
    'tipe_diizinkan' => ['image/jpeg', 'image/png', 'image/webp'],
    'jpeg_quality' => 85,
    'health_timeout' => 5,
];
