<?php

declare(strict_types=1);

return [
    'wilayah' => [
        'rt' => '07',
        'rw' => '06',
    ],
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password_awal' => env('ADMIN_PASSWORD_AWAL'),
    'nik_lock_timeout' => (int) env('NIK_LOCK_TIMEOUT', 5),
    'dokumentasi_rute' => [
        'ocr/ekstrak',
        'ketua-rt/data/*',
        'ketua-rt/penduduk/*/nik',
    ],
];
