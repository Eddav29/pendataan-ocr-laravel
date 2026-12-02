<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class KonfigurasiTest extends TestCase
{
    public function test_ocr_settings_use_the_expected_defaults(): void
    {
        $this->assertSame(25, config('ocr.timeout'));
        $this->assertSame(0.60, config('ocr.min_confidence'));
    }

    public function test_the_private_identity_disk_can_store_and_read_files_without_a_public_link(): void
    {
        $path = 'tests/konfigurasi-'.Str::uuid().'.tmp';
        $disk = Storage::disk('identitas');

        try {
            $this->assertTrue($disk->put($path, 'uji'));
            $this->assertSame('uji', $disk->get($path));
        } finally {
            $disk->delete($path);
        }

        $linkedTargets = array_map('strval', array_values(config('filesystems.links', [])));
        $this->assertNotContains(storage_path('app/private/identitas'), $linkedTargets);
    }

    public function test_the_security_log_channel_keeps_ninety_days(): void
    {
        $this->assertSame('daily', config('logging.channels.keamanan.driver'));
        $this->assertSame(storage_path('logs/keamanan.log'), config('logging.channels.keamanan.path'));
        $this->assertSame(90, config('logging.channels.keamanan.days'));
    }
}
