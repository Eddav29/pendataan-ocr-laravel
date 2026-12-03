<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

test('web responses include baseline security headers', function () {
    $response = $this->get(route('beranda'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('public resident registration is rate limited per IP', function () {
    RateLimiter::clear('127.0.0.1');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('pendataan-otomatis.kirim'), [])->assertStatus(302);
    }

    $this->post(route('pendataan-otomatis.kirim'), [])
        ->assertStatus(429);
});
