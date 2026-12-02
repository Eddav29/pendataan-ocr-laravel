<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Exceptions\OcrGagalException;
use App\Services\Ocr\OcrClient;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OcrClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ocr.url' => 'http://ocr.test/',
            'ocr.service_key' => 'test-service-key',
            'ocr.timeout' => 25,
            'ocr.connect_timeout' => 5,
            'ocr.retries' => 1,
            'ocr.retry_delay_ms' => 1000,
        ]);
        Http::preventStrayRequests();
    }

    #[Test]
    public function it_sends_only_the_document_type_and_jpeg_parts_and_maps_allowed_fields(): void
    {
        $payload = $this->payload();
        $payload['fields']['alamat'] = ['value' => 'NILAI-RAHASIA', 'confidence' => 0.99];
        Http::fake([
            '*' => Http::response($payload, 200, ['X-Request-Id' => 'req-123']),
        ]);

        $hasil = app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-123');

        self::assertSame('ok', $hasil->status);
        self::assertSame('req-123', $hasil->requestId);
        self::assertSame('NILAI-RAHASIA', $hasil->fields['alamat']['value']);
        Http::assertSent(function (Request $request): bool {
            $body = $request->body();

            return $request->method() === 'POST'
                && $request->url() === 'http://ocr.test/v1/ocr/extract'
                && $request->hasHeader('X-Service-Key', 'test-service-key')
                && $request->hasHeader('X-Request-Id', 'req-123')
                && substr_count($body, 'Content-Disposition: form-data; name="') === 2
                && str_contains($body, 'name="document_type"')
                && str_contains($body, 'name="file"; filename="dokumen.jpg"')
                && str_contains($body, 'KTP');
        });
    }

    #[Test]
    public function it_retries_transient_server_errors_once_and_returns_the_success(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 'error', 'code' => 'service_busy', 'message' => 'private'], 503)
                ->push($this->payload(), 200, ['X-Request-Id' => 'req-retry']),
        ]);

        $mulai = hrtime(true);
        $hasil = app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-retry');
        $jedaMs = (hrtime(true) - $mulai) / 1_000_000;

        self::assertSame('ok', $hasil->status);
        Http::assertSentCount(2);
        self::assertGreaterThanOrEqual(950, $jedaMs);
    }

    #[Test]
    public function it_does_not_retry_permanent_responses_and_classifies_them(): void
    {
        foreach ([401, 413, 415, 422] as $status) {
            Http::fake([
                '*' => Http::response([
                    'status' => 'error',
                    'code' => 'rejected',
                    'message' => 'must not be logged',
                ], $status),
            ]);

            try {
                app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-permanent');
                self::fail("Status {$status} harus gagal.");
            } catch (OcrGagalException $exception) {
                self::assertSame($status, $exception->statusHttp);
                self::assertSame($status === 401, $exception->konfigurasiSalah());
                self::assertSame(in_array($status, [413, 415, 422], true), $exception->fileDitolak());
            }

            Http::assertSentCount(1);
            Http::swap(new Factory);
            Http::preventStrayRequests();
        }
    }

    #[Test]
    public function it_retries_503_then_reports_unavailable_after_the_second_failure(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 'error', 'code' => 'service_busy'], 503)
                ->push(['status' => 'error', 'code' => 'service_busy'], 503),
        ]);

        $mulai = hrtime(true);

        try {
            app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-failed');
            self::fail('Layanan tetap sibuk harus menghasilkan exception.');
        } catch (OcrGagalException $exception) {
            self::assertTrue($exception->layananTidakTersedia());
            self::assertSame(503, $exception->statusHttp);
        }

        $jedaMs = (hrtime(true) - $mulai) / 1_000_000;
        Http::assertSentCount(2);
        self::assertGreaterThanOrEqual(950, $jedaMs);
    }

    #[Test]
    public function it_rejects_malformed_success_payloads_without_exposing_the_body(): void
    {
        Http::fake([
            '*' => Http::response([
                'status' => 'invalid',
                'fields' => ['nama_lengkap' => ['value' => 'NAMA-RAHASIA']],
            ], 200, ['X-Request-Id' => 'req-bad']),
        ]);

        try {
            app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-bad');
            self::fail('Payload tidak valid harus ditolak.');
        } catch (OcrGagalException $exception) {
            self::assertSame('invalid_response', $exception->kodeLayanan);
            self::assertStringNotContainsString('NAMA-RAHASIA', $exception->getMessage());
        }
    }

    #[Test]
    public function it_does_not_call_the_service_when_configuration_is_empty_and_health_is_safe(): void
    {
        config(['ocr.url' => '', 'ocr.service_key' => '']);

        try {
            app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-empty');
            self::fail('Konfigurasi kosong harus ditolak.');
        } catch (OcrGagalException $exception) {
            self::assertTrue($exception->konfigurasiSalah());
        }

        Http::assertNothingSent();
        self::assertFalse(app(OcrClient::class)->sehat());

        config(['ocr.url' => 'http://ocr.test']);
        Http::fake(['*' => Http::response(['status' => 'degraded'], 503)]);
        self::assertFalse(app(OcrClient::class)->sehat());

        Http::swap(new Factory);
        Http::fake(['*' => Http::failedConnection()]);
        self::assertFalse(app(OcrClient::class)->sehat());
    }

    #[Test]
    public function it_logs_only_safe_metadata_and_records_a_rejected_service_key_in_the_security_channel(): void
    {
        $defaultLog = storage_path('logs/ocr-client-test.log');
        $securityLog = storage_path('logs/ocr-security-test.log');
        config([
            'logging.default' => 'ocr-client-test',
            'logging.channels.ocr-client-test' => [
                'driver' => 'single',
                'path' => $defaultLog,
                'level' => 'debug',
            ],
            'logging.channels.keamanan' => [
                'driver' => 'single',
                'path' => $securityLog,
                'level' => 'debug',
            ],
        ]);
        Log::forgetChannel('ocr-client-test');
        Log::forgetChannel('keamanan');
        Http::fake([
            '*' => Http::response([
                'status' => 'error',
                'code' => 'unauthorized',
                'message' => 'PRIVATE-BODY-VALUE',
            ], 401, ['X-Request-Id' => 'req-security']),
        ]);

        try {
            app(OcrClient::class)->ekstrak('jpeg-bytes', JenisDokumen::KTP, 'req-security');
            self::fail('Respons 401 harus gagal.');
        } catch (OcrGagalException) {
            $logAplikasi = (string) file_get_contents($defaultLog);
            $logKeamanan = (string) file_get_contents($securityLog);

            self::assertStringContainsString('ocr.gagal', $logAplikasi);
            self::assertStringNotContainsString('PRIVATE-BODY-VALUE', $logAplikasi);
            self::assertStringNotContainsString('test-service-key', $logAplikasi);
            self::assertStringContainsString('ocr.kunci_ditolak', $logKeamanan);
            self::assertStringNotContainsString('test-service-key', $logKeamanan);
        } finally {
            Log::forgetChannel('ocr-client-test');
            Log::forgetChannel('keamanan');
            foreach ([$defaultLog, $securityLog] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'status' => 'ok',
            'request_id' => 'req-123',
            'document_type' => 'KTP',
            'quality' => ['acceptable' => true, 'reasons' => []],
            'fields' => [
                'nik' => ['value' => '3507123456789012', 'confidence' => 0.9],
                'nama_lengkap' => ['value' => 'NAMA CONTOH', 'confidence' => 0.9],
            ],
            'missing_fields' => [],
            'processing_ms' => 42,
        ];
    }
}
