<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Support\DecimalAmount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class BudgetVarianceService
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR RAB APPROVED PER PROYEK
    |--------------------------------------------------------------------------
    */

    public function approvedBudgets(
        array $filters = []
    ): Collection
    {
        $query = Budget::query()
            ->with([
                'unit',
                'project.units',
                'details.material',
                'details.unit',
            ])
            ->where('status', 'approved')
            ->where('is_locked', true)
            ->orderByDesc('revision_number')
            ->orderByDesc('id');

        if (!empty($filters['unit_id'])) {

            $unitId = (int) $filters['unit_id'];

            $query->where(function ($q) use ($unitId) {

                $q->whereHas(
                    'project.units',
                    fn ($unitQuery) =>
                        $unitQuery->where(
                            'units.id',
                            $unitId
                        )
                )->orWhere(
                    function ($legacyQuery) use ($unitId) {

                        $legacyQuery
                            ->whereNull('project_id')
                            ->where('unit_id', $unitId);
                    }
                );
            });
        }

        return $query
            ->get()
            ->unique(
                fn (Budget $budget) =>
                    $budget->project_id
                        ? 'project-'.$budget->project_id
                        : (
                            $budget->unit_id
                                ? 'legacy-unit-'.$budget->unit_id
                                : 'legacy-budget-'.$budget->id
                        )
            )
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | RAB ACUAN PROYEK
    |--------------------------------------------------------------------------
    */

    public function resolveApprovedBudget(
        Budget $budget
    ): ?Budget
    {
        $query = Budget::query()
            ->where('status', 'approved')
            ->where('is_locked', true);

        if ($budget->project_id) {

            $query->where(
                'project_id',
                $budget->project_id
            );

        } elseif ($budget->unit_id) {

            $query
                ->whereNull('project_id')
                ->where('unit_id', $budget->unit_id);

        } else {

            $query->whereKey($budget->id);
        }

        return $query
            ->orderByDesc('revision_number')
            ->orderByDesc('id')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | ANALISIS PENYIMPANGAN SATU PROYEK
    |--------------------------------------------------------------------------
    */

    public function analyze(
        Budget $budget,
        array $filters = []
    ): array
    {
        $budget->loadMissing([
            'unit',
            'project.units',
            'details.material',
            'details.unit',
            'creator',
            'approver',
        ]);

        $project = $budget->project;

        $projectName = $project?->project_name
            ?? (
                'Pembangunan '
                . ($budget->unit?->code ?? '-')
            );

        $unitCodes = $project
            ? $project->units
                ->pluck('code')
                ->implode(', ')
            : ($budget->unit?->code ?? '-');

        /*
        |--------------------------------------------------------------------------
        | INISIALISASI TOTAL
        |--------------------------------------------------------------------------
        */

        $budgetCents = DecimalAmount::cents(
            (string) $budget->total_amount
        );

        $actualCents = 0;

        $totalDetailCents = 0;

        $totalBudgetDetailCents = 0;

        $unbudgetedCents = 0;

        $priorRevisionCents = 0;

        $transactionCount = 0;

        $actualByDetail = [];

        $categorySummary = [];

        $componentRows = [];

        $unbudgetedRows = [];

        $priorRevisionRows = [];

        $historyRows = [];

        /*
        |--------------------------------------------------------------------------
        | INISIALISASI KATEGORI BIAYA
        |--------------------------------------------------------------------------
        */

        foreach (
            BudgetDetail::COST_TYPES
            as $key => $label
        ) {

            $categorySummary[$key] =
                $this->emptyCategory($label);
        }

        /*
        |--------------------------------------------------------------------------
        | ANGGARAN PER KATEGORI
        |--------------------------------------------------------------------------
        */

        foreach ($budget->details as $detail) {

            $key = $detail->cost_type;

            if (!isset($categorySummary[$key])) {

                $categorySummary[$key] =
                    $this->emptyCategory(
                        'Kategori Tidak Dikenal'
                    );
            }

            $amount = DecimalAmount::cents(
                (string) $detail->total_amount
            );

            $categorySummary[$key]
                ['budget_cents'] += $amount;

            $totalBudgetDetailCents += $amount;
        }

        $currentDetailIds = array_fill_keys(
            $budget->details
                ->pluck('id')
                ->all(),
            true
        );

        /*
        |--------------------------------------------------------------------------
        | QUERY REALISASI PROYEK
        |--------------------------------------------------------------------------
        */

        $realizationQuery = CostRealization::query()
            ->with([
                'details.material',
                'details.unit',
                'details.budgetDetail',
                'recorder',
            ]);

        if ($budget->project_id) {

            $realizationQuery->forProject(
                $budget->project_id
            );

        } else {

            $realizationQuery->where(
                'budget_id',
                $budget->id
            );
        }

        $this->applyDates(
            $realizationQuery,
            $filters
        );

        /*
        |--------------------------------------------------------------------------
        | AKUMULASI SELURUH REALISASI
        |--------------------------------------------------------------------------
        */

        foreach (
            $realizationQuery->lazyById(200)
            as $realization
        ) {

            $transactionCount++;

            $transactionCents =
                DecimalAmount::cents(
                    (string) $realization->total_amount
                );

            $actualCents += $transactionCents;

            $transactionDetailCents = 0;

            $transactionUnbudgetedCents = 0;

            $transactionUnbudgetedCount = 0;

            foreach (
                $realization->details as $line
            ) {

                $cents = DecimalAmount::cents(
                    (string) $line->total_amount
                );

                $totalDetailCents += $cents;

                $transactionDetailCents += $cents;

                $key = $line->cost_type;

                if (!isset($categorySummary[$key])) {

                    $categorySummary[$key] =
                        $this->emptyCategory(
                            'Kategori Tidak Dikenal'
                        );
                }

                $categorySummary[$key]
                    ['actual_cents'] += $cents;

                /*
                |--------------------------------------------------------------------------
                | BIAYA DI LUAR RAB
                |--------------------------------------------------------------------------
                */

                if ($line->budget_detail_id === null) {

                    $unbudgetedCents += $cents;

                    $transactionUnbudgetedCents +=
                        $cents;

                    $transactionUnbudgetedCount++;

                    $categorySummary[$key]
                        ['unbudgeted_cents'] += $cents;

                    $unbudgetedRows[] = [

                        'budget' => $budget,

                        'project_name' =>
                            $projectName,

                        'realization_id' =>
                            $realization->id,

                        'realization_number' =>
                            $realization->realization_number,

                        'realization_date' =>
                            $realization->realization_date,

                        'reference_number' =>
                            $realization->reference_number,

                        'cost_type' =>
                            $line->cost_type_label,

                        'item_name' =>
                            $line->item_label,

                        'work_component' =>
                            $line->work_component,

                        'allocation' =>
                            $line->allocation_label,

                        'quantity' =>
                            $line->quantity,

                        'unit_name' =>
                            $line->unit_label,

                        'unit_price' =>
                            $line->unit_price,

                        'reason' =>
                            $line->additional_reason,

                        'actual_cents' => $cents,

                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | REALISASI RAB VERSI SEBELUMNYA
                |--------------------------------------------------------------------------
                */

                $detailId =
                    $line->budget_detail_id;

                if (
                    !isset(
                        $currentDetailIds[$detailId]
                    )
                ) {

                    $priorRevisionCents += $cents;

                    $categorySummary[$key]
                        ['prior_revision_cents'] +=
                            $cents;

                    $priorRevisionRows[] = [

                        'budget' => $budget,

                        'project_name' =>
                            $projectName,

                        'realization_id' =>
                            $realization->id,

                        'realization_number' =>
                            $realization->realization_number,

                        'realization_date' =>
                            $realization->realization_date,

                        'original_budget_id' =>
                            $realization->budget_id,

                        'original_detail_id' =>
                            $detailId,

                        'item_name' =>
                            $line->item_label,

                        'cost_type' =>
                            $line->cost_type_label,

                        'allocation' =>
                            $line->allocation_label,

                        'actual_cents' => $cents,

                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | REALISASI KOMPONEN RAB AKTIF
                |--------------------------------------------------------------------------
                */

                if (
                    !isset(
                        $actualByDetail[$detailId]
                    )
                ) {

                    $actualByDetail[$detailId] = [

                        'actual_cents' => 0,

                        'quantity' => 0,

                        'count' => 0,

                    ];
                }

                $actualByDetail[$detailId]
                    ['actual_cents'] += $cents;

                $actualByDetail[$detailId]
                    ['quantity'] +=
                        (float) $line->quantity;

                $actualByDetail[$detailId]
                    ['count']++;
            }

            /*
            |--------------------------------------------------------------------------
            | RIWAYAT TRANSAKSI PROYEK
            |--------------------------------------------------------------------------
            */

            $historyRows[] = [

                'realization' => $realization,

                'id' => $realization->id,

                'realization_number' =>
                    $realization->realization_number,

                'realization_date' =>
                    $realization->realization_date,

                'reference_number' =>
                    $realization->reference_number,

                'recorded_by' =>
                    $realization->recorder?->name,

                'actual_cents' =>
                    $transactionCents,

                'detail_cents' =>
                    $transactionDetailCents,

                'unbudgeted_cents' =>
                    $transactionUnbudgetedCents,

                'unbudgeted_count' =>
                    $transactionUnbudgetedCount,

                'detail_count' =>
                    $realization->details->count(),

                'is_balanced' =>
                    $transactionCents
                    === $transactionDetailCents,

                'difference_cents' =>
                    $transactionCents
                    - $transactionDetailCents,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | ANALISIS KOMPONEN RAB
        |--------------------------------------------------------------------------
        */

        foreach ($budget->details as $detail) {

            $plannedCents = DecimalAmount::cents(
                (string) $detail->total_amount
            );

            $actualDetailCents =
                $actualByDetail[$detail->id]
                    ['actual_cents'] ?? 0;

            $plannedQuantity =
                (float) $detail->quantity;

            $actualQuantity =
                $actualByDetail[$detail->id]
                    ['quantity'] ?? 0;

            $actualQuantity = round(
                $actualQuantity,
                3
            );

            $plannedPrice =
                (float) $detail->unit_price;

            $averageActualPrice =
                $actualQuantity > 0
                    ? round(
                        ($actualDetailCents / 100)
                        / $actualQuantity,
                        2
                    )
                    : null;

            $quantityVariance = round(
                $plannedQuantity
                - $actualQuantity,
                3
            );

            $priceVariance =
                $averageActualPrice !== null
                    ? round(
                        $plannedPrice
                        - $averageActualPrice,
                        2
                    )
                    : null;

            $varianceCents =
                $plannedCents
                - $actualDetailCents;

            $componentRows[] = [

                'budget' => $budget,

                'detail' => $detail,

                'project_name' =>
                    $projectName,

                'unit_codes' =>
                    $unitCodes,

                'cost_type' =>
                    $detail->cost_type_label,

                'cost_type_key' =>
                    $detail->cost_type,

                'item_name' =>
                    $detail->item_label,

                'work_component' =>
                    $detail->work_component,

                'allocation' =>
                    $detail->allocation_label,

                'unit_name' =>
                    $detail->unit_label,

                'planned_quantity' =>
                    $plannedQuantity,

                'actual_quantity' =>
                    $actualQuantity,

                'quantity_variance' =>
                    $quantityVariance,

                'planned_unit_price' =>
                    $detail->unit_price,

                'average_actual_price' =>
                    $averageActualPrice,

                'price_variance' =>
                    $priceVariance,

                'budget_cents' =>
                    $plannedCents,

                'actual_cents' =>
                    $actualDetailCents,

                'variance_cents' =>
                    $varianceCents,

                'usage_percentage' =>
                    $this->percentage(
                        $actualDetailCents,
                        $plannedCents
                    ),

                'over' =>
                    $actualDetailCents
                    > $plannedCents,

                'quantity_over' =>
                    $quantityVariance < 0,

                'price_over' =>
                    $priceVariance !== null
                    && $priceVariance < 0,

                'transaction_count' =>
                    $actualByDetail[$detail->id]
                        ['count'] ?? 0,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | ANALISIS KATEGORI BIAYA
        |--------------------------------------------------------------------------
        */

        $categoryRows = [];

        foreach (
            $categorySummary as $key => $category
        ) {

            $planned =
                $category['budget_cents'];

            $actual =
                $category['actual_cents'];

            $categorySummary[$key]
                ['variance_cents'] =
                    $planned - $actual;

            $categorySummary[$key]
                ['usage_percentage'] =
                    $this->percentage(
                        $actual,
                        $planned
                    );

            $categorySummary[$key]
                ['over'] =
                    $actual > $planned;

            $categoryRows[] = [

                'budget' => $budget,

                'project_name' =>
                    $projectName,

                'cost_type' => $key,

            ] + $categorySummary[$key];
        }

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN PROYEK
        |--------------------------------------------------------------------------
        */

        $varianceCents =
            $budgetCents - $actualCents;

        $isOverBudget =
            $actualCents > $budgetCents;

        $overBudgetCents =
            max(
                0,
                $actualCents - $budgetCents
            );

        $overComponentRows = array_values(
            array_filter(
                $componentRows,
                fn ($row) => $row['over']
            )
        );

        $overCategoryRows = array_values(
            array_filter(
                $categoryRows,
                fn ($row) => $row['over']
            )
        );

        $dataDifferenceCents =
            $actualCents - $totalDetailCents;

        $budgetDifferenceCents =
            $budgetCents
            - $totalBudgetDetailCents;

        $transactionMismatchCount =
            count(
                array_filter(
                    $historyRows,
                    fn ($row) => !$row['is_balanced']
                )
            );

        /*
        |--------------------------------------------------------------------------
        | URUTKAN RIWAYAT BERDASARKAN TANGGAL
        |--------------------------------------------------------------------------
        */

        usort(
            $historyRows,
            function ($a, $b) {

                $dateComparison =
                    (
                        $b['realization_date']
                            ?->format('Y-m-d') ?? ''
                    )
                    <=>
                    (
                        $a['realization_date']
                            ?->format('Y-m-d') ?? ''
                    );

                return $dateComparison !== 0
                    ? $dateComparison
                    : $b['id'] <=> $a['id'];
            }
        );

        /*
        |--------------------------------------------------------------------------
        | HASIL ANALISIS
        |--------------------------------------------------------------------------
        */

        return [

            'budget' => $budget,

            'project' => $project,

            'project_name' =>
                $projectName,

            'unit_codes' =>
                $unitCodes ?: '-',

            'unit_count' =>
                $project
                    ? $project->units->count()
                    : ($budget->unit_id ? 1 : 0),

            'filters' => $filters,

            'budget_cents' =>
                $budgetCents,

            'actual_cents' =>
                $actualCents,

            'variance_cents' =>
                $varianceCents,

            'usage_percentage' =>
                $this->percentage(
                    $actualCents,
                    $budgetCents
                ),

            'over' =>
                $isOverBudget,

            'over_budget_cents' =>
                $overBudgetCents,

            'unbudgeted_cents' =>
                $unbudgetedCents,

            'unbudgeted_count' =>
                count($unbudgetedRows),

            'prior_revision_cents' =>
                $priorRevisionCents,

            'transaction_count' =>
                $transactionCount,

            'detail_cents' =>
                $totalDetailCents,

            'budget_detail_cents' =>
                $totalBudgetDetailCents,

            'data_difference_cents' =>
                $dataDifferenceCents,

            'budget_difference_cents' =>
                $budgetDifferenceCents,

            'transaction_mismatch_count' =>
                $transactionMismatchCount,

            'is_balanced' =>
                $dataDifferenceCents === 0
                && $budgetDifferenceCents === 0
                && $transactionMismatchCount === 0,

            'actual_by_detail' =>
                $actualByDetail,

            'category_summary' =>
                $categorySummary,

            'category_rows' =>
                $categoryRows,

            'component_rows' =>
                $componentRows,

            'over_component_rows' =>
                $overComponentRows,

            'over_component_count' =>
                count($overComponentRows),

            'over_category_rows' =>
                $overCategoryRows,

            'over_category_count' =>
                count($overCategoryRows),

            'unbudgeted_rows' =>
                $unbudgetedRows,

            'prior_revision_rows' =>
                $priorRevisionRows,

            'history_rows' =>
                $historyRows,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ANALISIS SELURUH PROYEK
    |--------------------------------------------------------------------------
    */

    public function overview(
        array $filters = []
    ): array
    {
        $budgets = $this->approvedBudgets(
            $filters
        );

        $projectRows = [];

        $categoryRows = [];

        $componentRows = [];

        $unbudgetedRows = [];

        $priorRevisionRows = [];

        $budgetTotal = 0;

        $actualTotal = 0;

        $unbudgetedTotal = 0;

        $priorRevisionTotal = 0;

        $overProjectCount = 0;

        $withinBudgetProjectCount = 0;

        foreach ($budgets as $budget) {

            $analysis = $this->analyze(
                $budget,
                $filters
            );

            /*
            |--------------------------------------------------------------------------
            | RINGKASAN PROYEK
            |--------------------------------------------------------------------------
            */

            $projectRows[] = [

                'budget' =>
                    $analysis['budget'],

                'project_name' =>
                    $analysis['project_name'],

                'unit_codes' =>
                    $analysis['unit_codes'],

                'unit_count' =>
                    $analysis['unit_count'],

                'budget_cents' =>
                    $analysis['budget_cents'],

                'actual_cents' =>
                    $analysis['actual_cents'],

                'variance_cents' =>
                    $analysis['variance_cents'],

                'usage_percentage' =>
                    $analysis['usage_percentage'],

                'unbudgeted_cents' =>
                    $analysis['unbudgeted_cents'],

                'unbudgeted_count' =>
                    $analysis['unbudgeted_count'],

                'prior_revision_cents' =>
                    $analysis['prior_revision_cents'],

                'transaction_count' =>
                    $analysis['transaction_count'],

                'detail_cents' =>
                    $analysis['detail_cents'],

                'data_difference_cents' =>
                    $analysis['data_difference_cents'],

                'budget_difference_cents' =>
                    $analysis['budget_difference_cents'],

                'transaction_mismatch_count' =>
                    $analysis['transaction_mismatch_count'],

                'is_balanced' =>
                    $analysis['is_balanced'],

                'over' =>
                    $analysis['over'],

            ];

            foreach (
                $analysis['category_rows'] as $row
            ) {

                $categoryRows[] = $row;
            }

            foreach (
                $analysis['component_rows'] as $row
            ) {

                $componentRows[] = $row;
            }

            foreach (
                $analysis['unbudgeted_rows'] as $row
            ) {

                $unbudgetedRows[] = $row;
            }

            foreach (
                $analysis['prior_revision_rows'] as $row
            ) {

                $priorRevisionRows[] = $row;
            }

            /*
            |--------------------------------------------------------------------------
            | AKUMULASI TOTAL
            |--------------------------------------------------------------------------
            */

            $budgetTotal +=
                $analysis['budget_cents'];

            $actualTotal +=
                $analysis['actual_cents'];

            $unbudgetedTotal +=
                $analysis['unbudgeted_cents'];

            $priorRevisionTotal +=
                $analysis['prior_revision_cents'];

            if ($analysis['over']) {

                $overProjectCount++;

            } else {

                $withinBudgetProjectCount++;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | DAFTAR OVERBUDGET
        |--------------------------------------------------------------------------
        */

        $overRows = array_values(
            array_filter(
                $componentRows,
                fn ($row) => $row['over']
            )
        );

        $overCategoryRows = array_values(
            array_filter(
                $categoryRows,
                fn ($row) => $row['over']
            )
        );

        $overProjectRows = array_values(
            array_filter(
                $projectRows,
                fn ($row) => $row['over']
            )
        );

        usort(
            $projectRows,
            fn ($a, $b) =>
                $a['variance_cents']
                <=> $b['variance_cents']
        );

        /*
        |--------------------------------------------------------------------------
        | HASIL LAPORAN KESELURUHAN
        |--------------------------------------------------------------------------
        */

        return [

            'rows' =>
                $componentRows,

            'overRows' =>
                $overRows,

            'projectRows' =>
                $projectRows,

            'categoryRows' =>
                $categoryRows,

            'unbudgetedRows' =>
                $unbudgetedRows,

            'priorRevisionRows' =>
                $priorRevisionRows,

            'overProjectRows' =>
                $overProjectRows,

            'overCategoryRows' =>
                $overCategoryRows,

            'projectCount' =>
                count($projectRows),

            'overProjectCount' =>
                $overProjectCount,

            'withinBudgetProjectCount' =>
                $withinBudgetProjectCount,

            'overCategoryCount' =>
                count($overCategoryRows),

            'overCount' =>
                count($overRows),

            'budgetTotal' =>
                $budgetTotal,

            'actualTotal' =>
                $actualTotal,

            'unbudgetedTotal' =>
                $unbudgetedTotal,

            'unbudgetedCount' =>
                count($unbudgetedRows),

            'priorRevisionTotal' =>
                $priorRevisionTotal,

            'varianceTotal' =>
                $budgetTotal - $actualTotal,

            'usagePercentage' =>
                $this->percentage(
                    $actualTotal,
                    $budgetTotal
                ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | INISIALISASI KATEGORI
    |--------------------------------------------------------------------------
    */

    private function emptyCategory(
        string $label
    ): array
    {
        return [

            'label' => $label,

            'budget_cents' => 0,

            'actual_cents' => 0,

            'unbudgeted_cents' => 0,

            'prior_revision_cents' => 0,

            'variance_cents' => 0,

            'usage_percentage' => 0,

            'over' => false,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER TANGGAL REALISASI
    |--------------------------------------------------------------------------
    */

    private function applyDates(
        Builder $query,
        array $filters
    ): void
    {
        if (!empty($filters['from'])) {

            $query->whereDate(
                'realization_date',
                '>=',
                $filters['from']
            );
        }

        if (!empty($filters['to'])) {

            $query->whereDate(
                'realization_date',
                '<=',
                $filters['to']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PERSENTASE PENGGUNAAN ANGGARAN
    |--------------------------------------------------------------------------
    */

    private function percentage(
        int $actual,
        int $budget
    ): ?float
    {
        if ($budget > 0) {

            return round(
                $actual / $budget * 100,
                2
            );
        }

        return $actual > 0
            ? null
            : 0.0;
    }
}