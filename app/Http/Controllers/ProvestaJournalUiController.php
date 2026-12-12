<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProvestaJournalUiController extends Controller
{
    private function journalQuery(Request $request)
    {
        abort_unless(
            $request->user()?->hasAnyRole([
                'Owner',
                'Departemen Accounting'
            ]),
            403
        );

        $dates = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        return Journal::query()
            ->with(['details.account'])
            ->when(
                !empty($dates['dari']),
                fn ($q) => $q->whereDate('journal_date', '>=', $dates['dari'])
            )
            ->when(
                !empty($dates['sampai']),
                fn ($q) => $q->whereDate('journal_date', '<=', $dates['sampai'])
            )
            ->orderBy('journal_date')
            ->orderBy('id');
    }

    public function index(Request $request): View
    {
        $query = $this->journalQuery($request);

        // Pagination jurnal tetap dipertahankan.
        $journals = (clone $query)
            ->paginate(12)
            ->withQueryString();

        // Menghitung total debit dan kredit seluruh periode.
        // Menggunakan integer sen untuk menjaga ketelitian nominal.
        $totalDebitCents = 0;
        $totalCreditCents = 0;

        foreach ((clone $query)->lazy(200) as $journal) {
            foreach ($journal->details as $detail) {
                $totalDebitCents += \App\Support\DecimalAmount::cents(
                    (string) $detail->debit
                );

                $totalCreditCents += \App\Support\DecimalAmount::cents(
                    (string) $detail->credit
                );
            }
        }

        $totalDebit = \App\Support\DecimalAmount::format(
            $totalDebitCents
        );

        $totalCredit = \App\Support\DecimalAmount::format(
            $totalCreditCents
        );

        $difference = \App\Support\DecimalAmount::format(
            abs($totalDebitCents - $totalCreditCents)
        );

        $isBalanced = $totalDebitCents === $totalCreditCents;

        return view('provesta.journals.index', compact(
            'journals',
            'totalDebit',
            'totalCredit',
            'difference',
            'isBalanced'
        ));
    }

    private static function safeCsv(string $value): string
    {
        // Prevent spreadsheet formula evaluation when a CSV is opened in Excel.
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value)
            ? "'".$value
            : $value;
    }

    public function csv(Request $request): StreamedResponse
    {
        $query = $this->journalQuery($request);

        $filename = 'PROVESTA_Jurnal_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query): void {

            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tanggal',
                'Nomor Jurnal',
                'Uraian Jurnal',
                'Akun',
                'Uraian Baris',
                'Debit (Rp)',
                'Kredit (Rp)',
                'Status'
            ], ';');

            foreach ($query->cursor() as $journal) {
                foreach ($journal->details as $detail) {

                    fputcsv($out, [
                        $journal->journal_date?->format('d/m/Y') ?? '',

                        self::safeCsv(
                            (string) $journal->journal_number
                        ),

                        self::safeCsv(
                            (string) ($journal->description ?? '')
                        ),

                        self::safeCsv(
                            (string) (
                                ($detail->account?->code ?? '')
                                .' - '.
                                ($detail->account?->name ?? '')
                            )
                        ),

                        self::safeCsv(
                            (string) ($detail->description ?? '')
                        ),

                        (string) $detail->debit,

                        (string) $detail->credit,

                        self::safeCsv(
                            (string) $journal->status
                        ),

                    ], ';');
                }
            }

            fclose($out);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8'
        ]);
    }
}
