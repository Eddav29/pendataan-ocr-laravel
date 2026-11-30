<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Ocr\OcrClient;
use Illuminate\Console\Command;

class OcrCek extends Command
{
    protected $signature = 'ocr:cek';

    protected $description = 'Memeriksa kesiapan layanan OCR.';

    public function handle(OcrClient $ocrClient): int
    {
        if (! $ocrClient->sehat()) {
            $this->error('Layanan OCR tidak siap');

            return self::FAILURE;
        }

        $this->info('Layanan OCR siap');

        return self::SUCCESS;
    }
}
