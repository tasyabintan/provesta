<?php

namespace App\Support;

use App\Models\Unit;

final class UnitCodeGenerator
{
    /**
     * Format kode unit lama: UNIT-A01, UNIT-A02, UNIT-A03, dst.
     * Memakai nomor terbesar yang sudah dipakai, bukan jumlah baris.
     * Preview kode diperiksa lagi saat form disimpan agar bentrok ditolak.
     */
    public static function generate(): string
    {
        $max = 0;

        Unit::query()->where('code', 'like', 'UNIT-A%')
            ->select('id', 'code')->chunkById(200, function ($units) use (&$max): void {
                foreach ($units as $unit) {
                    if (preg_match('/^UNIT-A(\d+)$/', (string) $unit->code, $matches)) {
                        $max = max($max, (int) $matches[1]);
                    }
                }
            });

        return 'UNIT-A' . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }
}
