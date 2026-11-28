<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Masker;
use PHPUnit\Framework\TestCase;

class MaskerTest extends TestCase
{
    public function test_it_keeps_only_the_first_four_digits_of_a_valid_nik(): void
    {
        $masked = Masker::nik('3507 1234 5678 9012');

        $this->assertSame('3507************', $masked);
        $this->assertSame(16, strlen($masked));
    }

    public function test_it_returns_null_for_null_or_empty_values(): void
    {
        $this->assertNull(Masker::nik(null));
        $this->assertNull(Masker::nik(''));
    }

    public function test_it_hides_every_digit_when_the_value_is_invalid(): void
    {
        $this->assertSame('****************', Masker::nik('123456789012345'));
    }
}
