<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\GambarUji;
use Tests\TestCase;

class OcrCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ocr.url' => 'http://ocr.test',
            'ocr.service_key' => 'test-service-key',
            'ocr.retries' => 0,
            'ocr.retry_delay_ms' => 0,
        ]);
        Storage::fake('identitas');
        Http::preventStrayRequests();
    }

    #[Test]
    public function it_reports_health_readiness_with_the_matching_exit_code(): void
    {
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        self::assertSame(0, Artisan::call('ocr:cek'));
        self::assertStringContainsString('Layanan OCR siap', Artisan::output());

        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['status' => 'degraded'], 503)]);

        self::assertSame(1, Artisan::call('ocr:cek'));
        self::assertStringContainsString('Layanan OCR tidak siap', Artisan::output());
    }

    #[Test]
    public function it_refuses_production_runs_and_masks_nik_in_manual_test_output(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ocr-test-');
        self::assertIsString($path);
        file_put_contents($path, GambarUji::jpeg());

        try {
            $this->app['env'] = 'production';
            self::assertSame(1, Artisan::call('ocr:coba', ['berkas' => $path, 'jenis' => 'KTP']));
            self::assertStringContainsString('tidak diizinkan', Artisan::output());
            Http::assertNothingSent();

            $this->app['env'] = 'testing';
            Http::fake([
                '*' => Http::response([
                    'status' => 'ok',
                    'request_id' => 'req-command',
                    'document_type' => 'KTP',
                    'quality' => ['acceptable' => true, 'reasons' => []],
                    'fields' => [
                        'nik' => ['value' => '3507123456789012', 'confidence' => 0.9],
                        'nama_lengkap' => ['value' => 'NAMA CONTOH', 'confidence' => 0.9],
                    ],
                    'missing_fields' => [],
                    'processing_ms' => 13,
                ], 200),
            ]);

            self::assertSame(0, Artisan::call('ocr:coba', ['berkas' => $path, 'jenis' => 'KTP']));
            $output = Artisan::output();

            self::assertStringContainsString('status: ok', $output);
            self::assertStringContainsString('nik: 3507************', $output);
            self::assertStringNotContainsString('3507123456789012', $output);
            self::assertStringContainsString('processing_ms: 13', $output);
            self::assertSame([], Storage::disk('identitas')->allFiles());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
