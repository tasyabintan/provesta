<?php

namespace App\Support;

use InvalidArgumentException;

final class BudgetMath
{
    public static function quantityMills(string $value): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,3}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Volume harus desimal positif maksimal 3 angka pecahan.');
        }
        return ((int) $parts[1] * 1000) + (int) str_pad($parts[2] ?? '', 3, '0');
    }

    public static function lineCents(string $quantity, string $unitPrice): int
    {
        $mills = self::quantityMills($quantity);
        $cents = DecimalAmount::cents($unitPrice);
        if ($mills <= 0 || $cents <= 0 || $mills > intdiv(PHP_INT_MAX, $cents)) {
            throw new InvalidArgumentException('Volume atau harga satuan tidak valid / terlalu besar.');
        }
        return intdiv(($mills * $cents) + 500, 1000);
    }

    public static function sumCents(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $cents = self::lineCents((string) $line['quantity'], (string) $line['unit_price']);
            if ($cents > PHP_INT_MAX - $total) {
                throw new InvalidArgumentException('Total terlalu besar.');
            }
            $total += $cents;
        }
        return $total;
    }
}
