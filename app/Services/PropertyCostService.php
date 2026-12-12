<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\Journal;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Support\DecimalAmount;
use Illuminate\Validation\ValidationException;

class PropertyCostService
{
    private const MAX_CENTS = 999999999999999999;

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN BIAYA PEROLEHAN UNIT
    |--------------------------------------------------------------------------
    */

    public function summarize(Unit $unit): array
    {
        $projects = $unit->constructionProjects()->get();

        $directCents = 0;
        $postedDirectCents = 0;
        $sharedCents = 0;

        $unpostedRealizations = [];
        $invalidRealizations = [];
        $directDetails = [];
        $sharedDetails = [];

        $categories = [
            'land_acquisition' => 0,
            'material' => 0,
            'labor' => 0,
            'transportation' => 0,
            'equipment_rental' => 0,
            'other' => 0,
        ];

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PROYEK
        |--------------------------------------------------------------------------
        */

        if ($projects->count() > 1) {
            throw ValidationException::withMessages([
                'unit' =>
                    'Unit terhubung dengan lebih dari satu proyek pembangunan.',
            ]);
        }

        $project = $projects->first();

        /*
        |--------------------------------------------------------------------------
        | AMBIL REALISASI AKTUAL
        |--------------------------------------------------------------------------
        */

        $realizations = CostRealization::query()
            ->with([
                'details',
                'budget',
            ])
            ->where(function ($query) use ($project, $unit) {

                $query->where('unit_id', $unit->id)
                    ->orWhereHas('details', function ($detailQuery) use ($unit) {

                        $detailQuery->where('unit_id', $unit->id);
                    });

                if ($project) {

                    $query->orWhereHas(
                        'budget',
                        function ($budgetQuery) use ($project) {

                            $budgetQuery->where(
                                'project_id',
                                $project->id
                            );
                        }
                    );
                }
            })
            ->orderBy('realization_date')
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | AMBIL JURNAL TERKAIT
        |--------------------------------------------------------------------------
        */

        $journals = Journal::query()
            ->with('details.account')
            ->where(
                'source_type',
                CostRealization::class
            )
            ->whereIn(
                'source_id',
                $realizations->pluck('id')
            )
            ->get()
            ->keyBy('source_id');

        /*
        |--------------------------------------------------------------------------
        | HITUNG BIAYA AKTUAL
        |--------------------------------------------------------------------------
        */

        foreach ($realizations as $realization) {

            $journal = $journals->get(
                $realization->id
            );

            $headerCents = DecimalAmount::cents(
                (string) $realization->total_amount
            );

            $detailCents = 0;

            foreach ($realization->details as $detail) {

                $detailCents = $this->addCents(
                    $detailCents,
                    DecimalAmount::cents(
                        (string) $detail->total_amount
                    )
                );
            }

            $validHeader =
                $headerCents > 0
                && $headerCents === $detailCents;

            $journalValid =
                $validHeader
                && $this->validRealizationJournal(
                    $journal,
                    $realization
                );

            foreach ($realization->details as $detail) {

                $amount = DecimalAmount::cents(
                    (string) $detail->total_amount
                );

                $isDirect =
                    (int) $detail->unit_id
                    === (int) $unit->id;

                $isShared =
                    $detail->unit_id === null
                    && $project !== null
                    && (int) $realization->budget?->project_id
                        === (int) $project->id;

                if (!$isDirect && !$isShared) {
                    continue;
                }

                if (
                    !$journal
                    || $journal->status !== 'posted'
                ) {

                    $unpostedRealizations[
                        $realization->id
                    ] = $realization->realization_number;

                } elseif (!$journalValid) {

                    $invalidRealizations[
                        $realization->id
                    ] = $realization->realization_number;
                }

                $row = [

                    'realization_id' =>
                        $realization->id,

                    'realization_number' =>
                        $realization->realization_number,

                    'realization_date' =>
                        $realization->realization_date
                            ?->format('Y-m-d'),

                    'detail_id' =>
                        $detail->id,

                    'cost_type' =>
                        $detail->cost_type,

                    'item_name' =>
                        $detail->item_label,

                    'amount_cents' =>
                        $amount,

                    'amount' =>
                        DecimalAmount::format($amount),

                    'journal_valid' =>
                        $journalValid,
                ];

                /*
                |--------------------------------------------------------------------------
                | BIAYA LANGSUNG UNIT
                |--------------------------------------------------------------------------
                */

                if ($isDirect) {

                    $directCents = $this->addCents(
                        $directCents,
                        $amount
                    );

                    if ($journalValid) {

                        $postedDirectCents = $this->addCents(
                            $postedDirectCents,
                            $amount
                        );
                    }

                    if (!array_key_exists(
                        $detail->cost_type,
                        $categories
                    )) {
                        $invalidRealizations[
                            $realization->id
                        ] = $realization->realization_number;
                    } else {

                        $categories[$detail->cost_type] =
                            $this->addCents(
                                $categories[$detail->cost_type],
                                $amount
                            );
                    }

                    $directDetails[] = $row;
                }

                /*
                |--------------------------------------------------------------------------
                | BIAYA BERSAMA PROYEK
                |--------------------------------------------------------------------------
                */

                if ($isShared) {

                    $sharedCents = $this->addCents(
                        $sharedCents,
                        $amount
                    );

                    $sharedDetails[] = $row;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | HASIL PERHITUNGAN SEMENTARA
        |--------------------------------------------------------------------------
        */

        return [

            'unit_id' =>
                $unit->id,

            'unit_code' =>
                $unit->code,

            'project_id' =>
                $project?->id,

            'project_name' =>
                $project?->project_name,

            'direct_cost_cents' =>
                $directCents,

            'direct_cost' =>
                DecimalAmount::format(
                    $directCents
                ),

            'posted_direct_cost_cents' =>
                $postedDirectCents,

            'posted_direct_cost' =>
                DecimalAmount::format(
                    $postedDirectCents
                ),

            'shared_project_cost_cents' =>
                $sharedCents,

            'shared_project_cost' =>
                DecimalAmount::format(
                    $sharedCents
                ),

            'category_costs' =>
                $categories,

            'direct_details' =>
                $directDetails,

            'shared_details' =>
                $sharedDetails,

            'unposted_realizations' =>
                array_values($unpostedRealizations),

            'invalid_realizations' =>
                array_values($invalidRealizations),

            'has_unposted_realizations' =>
                !empty($unpostedRealizations),

            'has_invalid_realizations' =>
                !empty($invalidRealizations),

            'requires_shared_allocation' =>
                $sharedCents > 0,

            'final_cost' =>
                $unit->final_cost,

            'is_cost_finalized' =>
                $unit->is_cost_finalized,

            // Biaya tanah dan alokasi bersama
            // belum terintegrasi pada tahap ini.

            'can_finalize' => false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI JURNAL REALISASI
    |--------------------------------------------------------------------------
    */

    private function validRealizationJournal(
        ?Journal $journal,
        CostRealization $realization
    ): bool
    {
        if (
            !$journal
            || $journal->status !== 'posted'
            || $journal->journal_date?->format('Y-m-d')
                !== $realization->realization_date?->format('Y-m-d')
        ) {
            return false;
        }

        $expected = DecimalAmount::cents(
            (string) $realization->total_amount
        );

        $totalDebit = 0;
        $totalCredit = 0;
        $constructionDebit = 0;

        foreach ($journal->details as $line) {

            $debit = DecimalAmount::cents(
                (string) $line->debit
            );

            $credit = DecimalAmount::cents(
                (string) $line->credit
            );

            if (
                !$line->account
                || $debit < 0
                || $credit < 0
                || ($debit > 0 && $credit > 0)
                || ($debit === 0 && $credit === 0)
            ) {
                return false;
            }

            $code = (string) $line->account->code;

            if (
                $debit > 0
                && $code !== '1104'
            ) {
                return false;
            }

            if (
                $credit > 0
                && !in_array(
                    $code,
                    ['1101', '1103', '2102'],
                    true
                )
            ) {
                return false;
            }

            $totalDebit = $this->addCents(
                $totalDebit,
                $debit
            );

            $totalCredit = $this->addCents(
                $totalCredit,
                $credit
            );

            if ($code === '1104') {

                $constructionDebit =
                    $this->addCents(
                        $constructionDebit,
                        $debit
                    );
            }
        }

        return $expected > 0
            && $totalDebit === $expected
            && $totalCredit === $expected
            && $constructionDebit === $expected;
    }

    /*
    |--------------------------------------------------------------------------
    | PENJUMLAHAN NOMINAL AMAN
    |--------------------------------------------------------------------------
    */

    private function addCents(
        int $current,
        int $amount
    ): int
    {
        if (
            $amount < 0
            || $amount > self::MAX_CENTS - $current
        ) {
            throw ValidationException::withMessages([
                'cost' =>
                    'Nominal biaya perolehan tidak valid atau melebihi batas.',
            ]);
        }

        return $current + $amount;
    }
}