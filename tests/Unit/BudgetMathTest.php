<?php

namespace Tests\Unit;

use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use PHPUnit\Framework\TestCase;

class BudgetMathTest extends TestCase
{
    public function test_quantity_times_unit_price_uses_integer_decimal_scaling(): void
    {
        $this->assertSame(8125, BudgetMath::lineCents('1.250', '65.00'));
        $this->assertSame(1, BudgetMath::lineCents('0.001', '5.00'));
        $this->assertSame('81.25', DecimalAmount::format(BudgetMath::lineCents('1.250', '65.00')));
    }

    public function test_totals_are_added_in_cents(): void
    {
        $this->assertSame(10000, BudgetMath::sumCents([
            ['quantity' => '2.000', 'unit_price' => '35.00'],
            ['quantity' => '1.000', 'unit_price' => '30.00'],
        ]));
    }
}
