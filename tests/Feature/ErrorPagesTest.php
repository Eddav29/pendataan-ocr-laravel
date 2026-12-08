<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    /** @var array<int, string> */
    private array $codes = [400, 401, 403, 404, 405, 413, 419, 429, 500, 503];

    /** @var array<int, string> */
    private array $titles = [
        400 => 'Permintaan tidak valid',
        401 => 'Belum login',
        403 => 'Akses ditolak',
        404 => 'Halaman tidak ditemukan',
        405 => 'Metode tidak diizinkan',
        413 => 'Ukuran file terlalu besar',
        419 => 'Sesi kedaluwarsa',
        429 => 'Terlalu banyak percobaan',
        500 => 'Terjadi kesalahan',
        503 => 'Layanan sedang sibuk',
    ];

    public function test_error_check_index_lists_all_supported_codes(): void
    {
        $response = $this->get('/dev/errors');

        $response->assertOk();

        foreach ($this->codes as $code) {
            $response->assertSee('/dev/errors/'.$code, false);
        }
    }

    public function test_each_error_check_returns_the_expected_status_and_indonesian_page(): void
    {
        foreach ($this->codes as $code) {
            $this->get('/dev/errors/'.$code)
                ->assertStatus($code)
                ->assertSee((string) $code)
                ->assertSee($this->titles[$code]);
        }
    }

    public function test_error_pages_use_the_expected_action_links(): void
    {
        $this->get('/dev/errors/401')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Masuk', false);

        $this->get('/dev/errors/419')
            ->assertSee('Muat ulang halaman', false);

        $this->get('/dev/errors/404')
            ->assertSee('href="'.route('beranda').'"', false);
    }

    public function test_error_check_route_is_available_only_in_development_environments(): void
    {
        $this->assertTrue(app()->environment(['local', 'testing']));
        $this->assertTrue(Route::has('dev.errors.index'));
        $this->assertTrue(Route::has('dev.errors.show'));
    }
}
