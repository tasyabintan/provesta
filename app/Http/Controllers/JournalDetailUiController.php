<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class JournalDetailUiController extends Controller
{
    public function show(Request $request, Journal $journal): View
    {
        abort_unless(
            $request->user()->hasAnyRole(['Owner', 'Departemen Accounting']),
            403
        );

        $journal->load(['details.account', 'creator']);

        $totals = $journal->details()
            ->selectRaw('COALESCE(SUM(debit), 0) AS total_debit, COALESCE(SUM(credit), 0) AS total_credit')
            ->first();

        $debit = (string) ($totals?->total_debit ?? '0.00');
        $credit = (string) ($totals?->total_credit ?? '0.00');

        // Normalisasi karakter desimal untuk perbandingan, tanpa konversi float.
        $normalize = static function (string $value): string {
            $parts = explode('.', $value, 2);
            $whole = ltrim($parts[0], '0');
            $fraction = str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');

            return ($whole === '' ? '0' : $whole) . '.' . $fraction;
        };

        return view('provesta.journal-detail', [
            'journal' => $journal,
            'totalDebit' => $debit,
            'totalCredit' => $credit,
            'isBalanced' => $normalize($debit) === $normalize($credit) && $journal->details->count() >= 2,
        ]);
    }
}
