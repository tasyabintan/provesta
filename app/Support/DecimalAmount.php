<?php

namespace App\Support;

use InvalidArgumentException;

final class DecimalAmount
{
    public static function cents(string $value): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,13})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Nominal harus berupa bilangan desimal positif dengan maksimal 2 angka pecahan.');
        }
        return ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function format(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Nominal negatif tidak diperbolehkan.');
        }
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
