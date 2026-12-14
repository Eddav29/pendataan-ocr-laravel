<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OcrBersihkanSementara extends Command
{
    protected $signature = 'ocr:cleanup-temp {--ttl=86400 : Umur maksimum file sementara dalam detik}';

    protected $description = 'Menghapus file OCR sementara yang sudah melewati TTL';

    public function handle(): int
    {
        $ttl = filter_var($this->option('ttl'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($ttl === false) {
            $this->error('TTL harus berupa bilangan bulat positif.');

            return self::INVALID;
        }

        $batasWaktu = now()->subSeconds($ttl)->timestamp;
        $disk = Storage::disk('identitas');
        $dihapus = 0;

        foreach ($disk->files('tmp') as $lokasi) {
            if ($disk->lastModified($lokasi) < $batasWaktu && $disk->delete($lokasi)) {
                $dihapus++;
            }
        }

        $this->info("File OCR sementara dihapus: {$dihapus}.");

        return self::SUCCESS;
    }
}
