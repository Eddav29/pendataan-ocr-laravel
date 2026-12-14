<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OcrCleanupTempCommandTest extends TestCase
{
    public function test_it_removes_only_temporary_files_older_than_the_ttl(): void
    {
        Storage::fake('identitas');
        $disk = Storage::disk('identitas');
        $disk->put('tmp/lama.jpg', 'synthetic-old');
        $disk->put('tmp/baru.jpg', 'synthetic-new');
        $disk->put('dokumen/1/final.jpg', 'synthetic-final');

        touch($disk->path('tmp/lama.jpg'), now()->subDay()->subMinute()->timestamp);

        Artisan::call('ocr:cleanup-temp', ['--ttl' => '86400']);

        $disk->assertMissing('tmp/lama.jpg');
        $disk->assertExists('tmp/baru.jpg');
        $disk->assertExists('dokumen/1/final.jpg');
        self::assertStringContainsString('1', Artisan::output());
    }

    public function test_it_rejects_an_invalid_ttl_without_deleting_files(): void
    {
        Storage::fake('identitas');
        $disk = Storage::disk('identitas');
        $disk->put('tmp/sintetis.jpg', 'synthetic');

        self::assertSame(2, Artisan::call('ocr:cleanup-temp', ['--ttl' => '0']));
        $disk->assertExists('tmp/sintetis.jpg');
    }
}
