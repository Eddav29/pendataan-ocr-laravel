<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Services\Ocr\OcrClient;
use App\Services\Ocr\OcrService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\GambarUji;
use Tests\TestCase;

class OcrEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ocr.url' => 'http://ocr.test',
            'ocr.service_key' => 'test-service-key',
            'ocr.retries' => 1,
            'ocr.retry_delay_ms' => 0,
        ]);
        Storage::fake('identitas');
        Http::preventStrayRequests();
    }

    #[Test]
    public function it_returns_only_mapped_suggestions_and_keeps_the_file_in_private_temporary_storage(): void
    {
        $payload = $this->payload();
        $payload['fields']['alamat'] = ['value' => 'JALAN RAHASIA', 'confidence' => 0.99];
        $payload['fields']['nomor_kk'] = ['value' => '9999999999999999', 'confidence' => 0.99];
        Http::fake(['*' => Http::response($payload, 200)]);

        $response = $this->unggah();

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('jenis_dokumen', 'KTP')
            ->assertJsonPath('saran.nik', '3507123456789012')
            ->assertJsonPath('saran.nama_lengkap', 'NAMA CONTOH')
            ->assertJsonPath('gambar_tersimpan', true)
            ->assertJsonMissingPath('token')
            ->assertJsonMissingPath('nomor_dokumen')
            ->assertJsonMissingPath('confidence')
            ->assertJsonMissingPath('saran.alamat')
            ->assertJsonMissingPath('saran.nomor_kk');
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $keadaan = session('wizard.ocr');
        self::assertIsArray($keadaan);
        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $keadaan['token']);
        self::assertArrayNotHasKey('alamat', $keadaan['saran']);
        self::assertArrayNotHasKey('nomor_kk', $keadaan['saran']);
        self::assertSame([$keadaan['token'].'.jpg'], array_map(
            'basename',
            Storage::disk('identitas')->allFiles('tmp'),
        ));
    }

    #[Test]
    public function it_discards_low_quality_images_and_does_not_keep_wizard_state(): void
    {
        Http::fake([
            '*' => Http::response([
                'status' => 'quality_failed',
                'request_id' => 'req-quality',
                'document_type' => 'KTP',
                'quality' => ['acceptable' => false, 'reasons' => ['blur', 'too_dark']],
                'fields' => (object) [],
                'missing_fields' => [],
                'processing_ms' => 12,
            ], 200),
        ]);

        $response = $this->unggah()
            ->assertOk()
            ->assertJsonPath('status', 'quality_failed')
            ->assertJsonPath('gambar_tersimpan', false)
            ->assertJsonPath('saran', [])
            ->assertJsonPath('alasan_kualitas.0', 'Foto buram. Ambil ulang dengan fokus yang jelas.');

        self::assertStringContainsString('"saran":{}', $response->getContent());
        self::assertNull(session('wizard.ocr'));
        self::assertSame([], Storage::disk('identitas')->allFiles('tmp'));
    }

    #[Test]
    public function it_keeps_the_required_image_and_returns_manual_mode_when_the_service_is_unavailable(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 'error', 'code' => 'service_busy'], 503)
                ->push(['status' => 'error', 'code' => 'service_busy'], 503),
        ]);

        $response = $this->unggah()
            ->assertOk()
            ->assertJsonPath('status', 'manual')
            ->assertJsonPath('saran', [])
            ->assertJsonPath('gambar_tersimpan', true);

        self::assertStringContainsString('"saran":{}', $response->getContent());
        self::assertTrue(session('wizard.ocr.mode_manual'));
        self::assertCount(1, Storage::disk('identitas')->allFiles('tmp'));
        Http::assertSentCount(2);
    }

    #[Test]
    public function it_turns_service_file_rejections_into_validation_errors_and_removes_the_upload(): void
    {
        Http::fake([
            '*' => Http::response([
                'status' => 'error',
                'code' => 'unsupported_media',
                'message' => 'not for user',
            ], 415),
        ]);

        $this->unggah()
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        self::assertSame([], Storage::disk('identitas')->allFiles('tmp'));
        self::assertNull(session('wizard.ocr'));
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_validates_missing_fields_and_non_image_uploads_without_calling_fastapi(): void
    {
        $this->post('/ocr/ekstrak', [], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto', 'jenis_dokumen']);

        $this->post('/ocr/ekstrak', [
            'foto' => UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo "no";'),
            'jenis_dokumen' => 'KTP',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        Http::assertNothingSent();
        self::assertSame([], Storage::disk('identitas')->allFiles('tmp'));
    }

    #[Test]
    public function it_removes_the_temporary_file_when_an_unexpected_ocr_exception_occurs(): void
    {
        $this->app->instance(
            OcrClient::class,
            \Mockery::mock(OcrClient::class)
                ->shouldReceive('ekstrak')
                ->andThrow(new RuntimeException('synthetic OCR failure'))
                ->getMock(),
        );

        try {
            app(OcrService::class)->proses(
                UploadedFile::fake()->createWithContent('ktp.jpg', GambarUji::jpeg()),
                JenisDokumen::KTP,
            );
            self::fail('Exception OCR sintetis harus diteruskan.');
        } catch (RuntimeException $exception) {
            self::assertSame('synthetic OCR failure', $exception->getMessage());
            self::assertSame([], Storage::disk('identitas')->allFiles('tmp'));
            self::assertNull(session('wizard.ocr'));
        }
    }

    #[Test]
    public function it_removes_the_previous_temporary_file_when_ocr_is_retried_and_supports_explicit_cleanup(): void
    {
        Http::fake(['*' => Http::response($this->payload(), 200)]);
        $this->unggah()->assertOk();
        $tokenLama = session('wizard.ocr.token');

        Http::fake(['*' => Http::response($this->payload(), 200)]);
        $this->unggah()->assertOk();
        $tokenBaru = session('wizard.ocr.token');

        self::assertNotSame($tokenLama, $tokenBaru);
        Storage::disk('identitas')->assertMissing("tmp/{$tokenLama}.jpg");
        Storage::disk('identitas')->assertExists("tmp/{$tokenBaru}.jpg");

        app(OcrService::class)->lupakan();

        Storage::disk('identitas')->assertMissing("tmp/{$tokenBaru}.jpg");
        self::assertNull(app(OcrService::class)->keadaanSaatIni());
    }

    #[Test]
    public function it_limits_ocr_to_ten_requests_per_ten_minutes_for_each_ip(): void
    {
        RateLimiter::clear('ocr|127.0.0.1');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/ocr/ekstrak', [], ['Accept' => 'application/json'])
                ->assertUnprocessable();
        }

        $this->post('/ocr/ekstrak', [], ['Accept' => 'application/json'])
            ->assertTooManyRequests();
        Http::assertNothingSent();
    }

    private function unggah()
    {
        return $this->post('/ocr/ekstrak', [
            'foto' => UploadedFile::fake()->createWithContent('ktp.jpg', GambarUji::jpeg()),
            'jenis_dokumen' => 'KTP',
        ], ['Accept' => 'application/json']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'status' => 'ok',
            'request_id' => 'req-endpoint',
            'document_type' => 'KTP',
            'quality' => ['acceptable' => true, 'reasons' => []],
            'fields' => [
                'nik' => ['value' => '3507123456789012', 'confidence' => 0.9],
                'nama_lengkap' => ['value' => 'NAMA CONTOH', 'confidence' => 0.9],
                'nomor_dokumen' => ['value' => 'DOC-123', 'confidence' => 0.9],
            ],
            'missing_fields' => [],
            'processing_ms' => 42,
        ];
    }
}
