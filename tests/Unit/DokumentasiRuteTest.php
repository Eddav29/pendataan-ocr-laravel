<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\DokumentasiRute;
use Illuminate\Routing\Route;
use Tests\TestCase;

class DokumentasiRuteTest extends TestCase
{
    public function test_it_includes_only_the_configured_internal_json_routes(): void
    {
        foreach ([
            'ocr/ekstrak',
            'ketua-rt/data/penduduk',
            'ketua-rt/data/kk',
            'ketua-rt/data/pengajuan',
            'ketua-rt/data/log',
            'ketua-rt/penduduk/{id}/nik',
        ] as $uri) {
            $this->assertTrue(DokumentasiRute::termasuk($this->route($uri)), $uri);
        }

        foreach ([
            'ketua-rt/validasi',
            'warga/dashboard',
            'dokumen/{id}',
            'masuk',
            'docs/api',
            'api/apa-saja',
        ] as $uri) {
            $this->assertFalse(DokumentasiRute::termasuk($this->route($uri)), $uri);
        }
    }

    private function route(string $uri): Route
    {
        return new Route(['GET'], $uri, static fn (): null => null);
    }
}
