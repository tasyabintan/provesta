<?php

namespace Tests\Unit;

use App\Support\DecimalAmount;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DecimalAmountTest extends TestCase
{
    public function test_formats_exact_decimal_without_floats(): void
    {
        $this->assertSame(9000000000, DecimalAmount::cents('90000000.00'));
        $this->assertSame('90000000.00', DecimalAmount::format(9000000000));
    }

    public function test_rejects_negative_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalAmount::cents('-100.00');
    }
}
