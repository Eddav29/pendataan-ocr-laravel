<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\NikNormalizer;
use PHPUnit\Framework\TestCase;

class NikNormalizerTest extends TestCase
{
    public function test_it_keeps_sixteen_digits_and_removes_separators(): void
    {
        $this->assertSame('1234567890123456', NikNormalizer::normalisasi('1234567890123456'));
        $this->assertSame('1234567890123456', NikNormalizer::normalisasi('1234 5678.9012-3456'));
    }

    public function test_it_rejects_values_that_do_not_normalize_to_sixteen_digits(): void
    {
        foreach ([
            '123456789012345',
            '12345678901234567',
            '123456789012345a',
            null,
            '',
        ] as $nilai) {
            $this->assertNull(NikNormalizer::normalisasi($nilai));
            $this->assertFalse(NikNormalizer::valid($nilai));
        }
    }

    public function test_it_reports_valid_sixteen_digit_values(): void
    {
        $this->assertTrue(NikNormalizer::valid('1234-5678-9012-3456'));
    }
}
