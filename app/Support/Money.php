<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function compare(string $first, string $second): int
    {
        return strcmp(self::cents($first), self::cents($second)) <=> 0;
    }

    private static function cents(string $amount): string
    {
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Nominal uang tidak valid.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        return str_pad($whole, 24, '0', STR_PAD_LEFT).str_pad($fraction, 2, '0');
    }
}
