<?php

namespace App\Support;

final class DisplayMoney
{
    /**
     * Format nominal decimal tanpa float agar sen tidak hilang.
     * Contoh: 31666666.74 => Rp31.666.666,74.
     */
    public static function idr(string|int|null $amount): string
    {
        $value = trim((string) ($amount ?? '0'));
        if (!preg_match('/^-?\d+(?:\.\d{1,2})?$/D', $value)) {
            return 'Rp0,00';
        }

        $negative = str_starts_with($value, '-');
        $parts = explode('.', ltrim($value, '-'));
        $integer = ltrim($parts[0], '0');
        $integer = $integer === '' ? '0' : $integer;
        $fraction = str_pad($parts[1] ?? '', 2, '0', STR_PAD_RIGHT);
        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $integer);

        return ($negative ? '-Rp' : 'Rp') . $grouped . ',' . $fraction;
    }
}
