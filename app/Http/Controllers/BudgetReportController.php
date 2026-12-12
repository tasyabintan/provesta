<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Models\Unit;
use App\Services\BudgetVarianceService;
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class BudgetReportController extends Controller
{
    public function __construct(
        private readonly BudgetVarianceService $varianceService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | LAPORAN RAB PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function budgets(
        ReportFilterRequest $request
    ): View
    {
        $filters = $request->validated();

        $q = Budget::query()
            ->with([
                'unit',
                'project.units',
                'creator',
                'approver',
            ]);

        $this->projectUnit($q, $filters);

        $this->dates(
            $q,
            'created_at',
            $filters
        );

        $rows = (clone $q)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $approvedBudgets = $this->varianceService
            ->approvedBudgets($filters);

        $approvedBudgets = $approvedBudgets
            ->filter(function (Budget $budget) use ($filters) {

                $createdDate = $budget->created_at
                    ?->format('Y-m-d');

                if (
                    !empty($filters['from'])
                    && (
                        !$createdDate
                        || $createdDate < $filters['from']
                    )
                ) {
                    return false;
                }

                if (
                    !empty($filters['to'])
                    && (
                        !$createdDate
                        || $createdDate > $filters['to']
                    )
                ) {
                    return false;
                }

                return true;

            })
            ->values();

        $approvedTotalCents = 0;

        foreach ($approvedBudgets as $budget) {

            $approvedTotalCents +=
                DecimalAmount::cents(
                    (string) $budget->total_amount
                );
        }

        $projectCount = (clone $q)
            ->whereNotNull('project_id')
            ->distinct()
            ->count('project_id');

        $legacyProjectCount = (clone $q)
            ->whereNull('project_id')
            ->whereNotNull('unit_id')
            ->distinct()
            ->count('unit_id');

        $orphanBudgetCount = (clone $q)
            ->whereNull('project_id')
            ->whereNull('unit_id')
            ->count();

        $projectCount +=
            $legacyProjectCount
            + $orphanBudgetCount;

        $submittedCount = (clone $q)
            ->whereIn(
                'status',
                ['submitted', 'draft']
            )
            ->count();

        $approvedRecordCount = (clone $q)
            ->where('status', 'approved')
            ->count();

        return view(
            'provesta.reports.budget-index',
            $this->common($filters) + [

                'rows' => $rows,

                'count' =>
                    (clone $q)->count(),

                'projectCount' =>
                    $projectCount,

                'submittedCount' =>
                    $submittedCount,

                'approvedCount' =>
                    $approvedBudgets->count(),

                'approvedRecordCount' =>
                    $approvedRecordCount,

                'approvedTotal' =>
                    DecimalAmount::format(
                        $approvedTotalCents
                    ),

                'approvedTotalCents' =>
                    $approvedTotalCents,

                'approvedBudgets' =>
                    $approvedBudgets,

            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN REALISASI BIAYA PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function realizations(
        ReportFilterRequest $request
    ): View
    {
        $filters = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | PENGAMBILAN SELURUH TRANSAKSI REALISASI
        |--------------------------------------------------------------------------
        */

        $query = CostRealization::query()
            ->with([
                'unit',
                'budget.unit',
                'budget.project.units',
                'recorder',
                'details.material',
                'details.unit',
                'details.budgetDetail.material',
            ]);

        /*
        |--------------------------------------------------------------------------
        | FILTER PERIODE REALISASI
        |--------------------------------------------------------------------------
        */

        $this->dates(
            $query,
            'realization_date',
            $filters
        );

        /*
        |--------------------------------------------------------------------------
        | FILTER UNIT PEMBANGUNAN
        |--------------------------------------------------------------------------
        */

        if (!empty($filters['unit_id'])) {

            $unitId = (int) $filters['unit_id'];

            $query->where(
                function (Builder $q) use ($unitId) {

                    $q->whereHas(
                        'budget.project.units',
                        fn (Builder $units) =>
                            $units->where(
                                'units.id',
                                $unitId
                            )
                    );

                    $q->orWhereHas(
                        'budget',
                        function (Builder $budget) use ($unitId) {

                            $budget
                                ->whereNull('project_id')
                                ->where('unit_id', $unitId);
                        }
                    );

                    $q->orWhere(
                        function (Builder $legacy) use ($unitId) {

                            $legacy
                                ->where('unit_id', $unitId)
                                ->whereDoesntHave(
                                    'budget.project'
                                );
                        }
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | URUTAN TRANSAKSI SECARA KRONOLOGIS
        |--------------------------------------------------------------------------
        */

        $records = $query
            ->orderBy('realization_date')
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | INISIALISASI DATA LAPORAN
        |--------------------------------------------------------------------------
        */

        $transactionRows = [];

        $detailRows = [];

        $projectGroups = [];

        $categoryGroups = [];

        $monthlyGroups = [];

        $unbudgetedRows = [];

        $totalCents = 0;

        $totalDetailCents = 0;

        $unbudgetedCents = 0;

        $unbudgetedCount = 0;

        $mismatchCount = 0;

        /*
        |--------------------------------------------------------------------------
        | LIMA KATEGORI BIAYA PEMBANGUNAN
        |--------------------------------------------------------------------------
        */

        foreach (
            BudgetDetail::COST_TYPES
            as $key => $label
        ) {

            $categoryGroups[$key] = [

                'cost_type' => $key,

                'label' => $label,

                'actual_cents' => 0,

                'detail_count' => 0,

                'unbudgeted_cents' => 0,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | PENGELOMPOKAN TRANSAKSI DAN RINCIAN BIAYA
        |--------------------------------------------------------------------------
        */

        foreach ($records as $record) {

            $budget = $record->budget;

            $project = $budget?->project;

            $projectName =
                $project?->project_name
                ?? (
                    'Pembangunan '.
                    (
                        $budget?->unit?->code
                        ?? $record->unit?->code
                        ?? 'Tanpa Proyek'
                    )
                );

            $unitCodes = $project
                ? $project->units
                    ->pluck('code')
                    ->implode(', ')
                : (
                    $budget?->unit?->code
                    ?? $record->unit?->code
                    ?? '-'
                );

            $projectKey = $project
                ? 'project-'.$project->id
                : (
                    $budget?->unit_id
                    || $record->unit_id

                        ? 'legacy-unit-'.
                            (
                                $budget?->unit_id
                                ?? $record->unit_id
                            )

                        : 'legacy-budget-'.
                            (
                                $budget?->id
                                ?? 'none'
                            )
                );

            $recordCents = DecimalAmount::cents(
                (string) $record->total_amount
            );

            $totalCents += $recordCents;

            /*
            |--------------------------------------------------------------------------
            | INISIALISASI REKAP PROYEK
            |--------------------------------------------------------------------------
            */

            if (!isset($projectGroups[$projectKey])) {

                $projectGroups[$projectKey] = [

                    'project_id' =>
                        $project?->id,

                    'project_name' =>
                        $projectName,

                    'unit_codes' =>
                        $unitCodes ?: '-',

                    'unit_count' =>
                        $project
                            ? $project->units->count()
                            : (
                                $budget?->unit_id
                                || $record->unit_id
                                    ? 1
                                    : 0
                            ),

                    'actual_cents' => 0,

                    'detail_cents' => 0,

                    'transaction_count' => 0,

                    'detail_count' => 0,

                    'unbudgeted_cents' => 0,

                    'unbudgeted_count' => 0,

                    'budget_numbers' => [],

                ];
            }

            $projectGroups[$projectKey]
                ['actual_cents'] += $recordCents;

            $projectGroups[$projectKey]
                ['transaction_count']++;

            if ($budget?->budget_number) {

                $projectGroups[$projectKey]
                    ['budget_numbers']
                    [$budget->budget_number] = true;
            }

            /*
            |--------------------------------------------------------------------------
            | REKAP BULANAN
            |--------------------------------------------------------------------------
            */

            $monthKey = $record->realization_date
                ?->format('Y-m')
                ?? 'unknown';

            if (!isset($monthlyGroups[$monthKey])) {

                $monthlyGroups[$monthKey] = [

                    'month' => $monthKey,

                    'label' =>
                        $record->realization_date
                            ?->copy()
                            ->locale('id')
                            ->translatedFormat('F Y')
                        ?? 'Tanggal tidak tersedia',

                    'actual_cents' => 0,

                    'transaction_count' => 0,

                    'detail_count' => 0,

                ];
            }

            $monthlyGroups[$monthKey]
                ['actual_cents'] += $recordCents;

            $monthlyGroups[$monthKey]
                ['transaction_count']++;

            /*
            |--------------------------------------------------------------------------
            | RINCIAN SETIAP TRANSAKSI
            |--------------------------------------------------------------------------
            */

            $recordDetailCents = 0;

            $recordUnbudgetedCents = 0;

            $recordUnbudgetedCount = 0;

            foreach ($record->details as $detail) {

                $costType =
                    $detail->cost_type
                    ?? 'material';

                $costTypeLabel =
                    BudgetDetail::COST_TYPES[$costType]
                    ?? 'Kategori Tidak Diketahui';

                if (!isset($categoryGroups[$costType])) {

                    $categoryGroups[$costType] = [

                        'cost_type' =>
                            $costType,

                        'label' =>
                            $costTypeLabel,

                        'actual_cents' => 0,

                        'detail_count' => 0,

                        'unbudgeted_cents' => 0,

                    ];
                }

                $detailCents = DecimalAmount::cents(
                    (string) $detail->total_amount
                );

                $isUnbudgeted =
                    $detail->budget_detail_id === null;

                $recordDetailCents += $detailCents;

                $totalDetailCents += $detailCents;

                $categoryGroups[$costType]
                    ['actual_cents'] += $detailCents;

                $categoryGroups[$costType]
                    ['detail_count']++;

                $projectGroups[$projectKey]
                    ['detail_cents'] += $detailCents;

                $projectGroups[$projectKey]
                    ['detail_count']++;

                $monthlyGroups[$monthKey]
                    ['detail_count']++;

                /*
                |--------------------------------------------------------------------------
                | IDENTITAS RINCIAN REALISASI
                |--------------------------------------------------------------------------
                */

                $detailRow = [

                    'id' =>
                        $detail->id,

                    'realization_id' =>
                        $record->id,

                    'realization_number' =>
                        $record->realization_number,

                    'realization_date' =>
                        $record->realization_date,

                    'reference_number' =>
                        $record->reference_number,

                    'budget_id' =>
                        $budget?->id,

                    'budget_number' =>
                        $budget?->budget_number
                        ?? '-',

                    'budget' =>
                        $budget,

                    'project_id' =>
                        $project?->id,

                    'project_name' =>
                        $projectName,

                    'unit_codes' =>
                        $unitCodes ?: '-',

                    'cost_type' =>
                        $costTypeLabel,

                    'cost_type_key' =>
                        $costType,

                    'item_name' =>
                        $detail->item_label,

                    'work_component' =>
                        $detail->work_component
                        ?? $detail->budgetDetail
                            ?->work_component
                        ?? '-',

                    'allocation' =>
                        $detail->allocation_label,

                    'quantity' =>
                        $detail->quantity,

                    'unit_name' =>
                        $detail->unit_label,

                    'unit_price' =>
                        $detail->unit_price,

                    'actual_cents' =>
                        $detailCents,

                    'is_unbudgeted' =>
                        $isUnbudgeted,

                    'reason' =>
                        $detail->additional_reason,

                    'recorded_by' =>
                        $record->recorder?->name
                        ?? '-',

                ];

                $detailRows[] = $detailRow;

                /*
                |--------------------------------------------------------------------------
                | BIAYA DI LUAR RAB
                |--------------------------------------------------------------------------
                */

                if ($isUnbudgeted) {

                    $unbudgetedRows[] =
                        $detailRow;

                    $unbudgetedCents +=
                        $detailCents;

                    $unbudgetedCount++;

                    $recordUnbudgetedCents +=
                        $detailCents;

                    $recordUnbudgetedCount++;

                    $categoryGroups[$costType]
                        ['unbudgeted_cents'] +=
                            $detailCents;

                    $projectGroups[$projectKey]
                        ['unbudgeted_cents'] +=
                            $detailCents;

                    $projectGroups[$projectKey]
                        ['unbudgeted_count']++;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | PEMERIKSAAN KESESUAIAN NOMINAL
            |--------------------------------------------------------------------------
            */

            $differenceCents =
                $recordCents
                - $recordDetailCents;

            $isBalanced =
                $differenceCents === 0;

            if (!$isBalanced) {

                $mismatchCount++;
            }

            /*
            |--------------------------------------------------------------------------
            | RINGKASAN TRANSAKSI
            |--------------------------------------------------------------------------
            */

            $transactionRows[] = [

                'id' =>
                    $record->id,

                'realization_number' =>
                    $record->realization_number,

                'realization_date' =>
                    $record->realization_date,

                'reference_number' =>
                    $record->reference_number,

                'project_name' =>
                    $projectName,

                'unit_codes' =>
                    $unitCodes ?: '-',

                'budget_number' =>
                    $budget?->budget_number
                    ?? '-',

                'detail_count' =>
                    $record->details->count(),

                'actual_cents' =>
                    $recordCents,

                'detail_cents' =>
                    $recordDetailCents,

                'unbudgeted_cents' =>
                    $recordUnbudgetedCents,

                'unbudgeted_count' =>
                    $recordUnbudgetedCount,

                'difference_cents' =>
                    $differenceCents,

                'is_balanced' =>
                    $isBalanced,

                'recorded_by' =>
                    $record->recorder?->name
                    ?? '-',

                'notes' =>
                    $record->notes,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | FINALISASI REKAPITULASI PROYEK
        |--------------------------------------------------------------------------
        */

        foreach ($projectGroups as &$group) {

            $group['budget_numbers'] =
                implode(
                    ', ',
                    array_keys(
                        $group['budget_numbers']
                    )
                ) ?: '-';
        }

        unset($group);

        $projectRows = array_values(
            $projectGroups
        );

        $categoryRows = array_values(
            $categoryGroups
        );

        ksort($monthlyGroups);

        $monthlyRows = array_values(
            $monthlyGroups
        );

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN AKHIR LAPORAN
        |--------------------------------------------------------------------------
        */

        $transactionCount = count(
            $transactionRows
        );

        $detailCount = count(
            $detailRows
        );

        $projectCount = count(
            $projectRows
        );

        $dataDifferenceCents =
            $totalCents
            - $totalDetailCents;

        $isBalanced =
            $dataDifferenceCents === 0
            && $mismatchCount === 0;

        /*
        |--------------------------------------------------------------------------
        | KOMPATIBILITAS TAMPILAN LAPORAN SEBELUMNYA
        |--------------------------------------------------------------------------
        |
        | Data ini dipertahankan agar Blade yang lama
        | tetap dapat dibuka sebelum redesign selesai.
        |
        */

        $report = $this->varianceService
            ->overview($filters);

        $summaryRows = [];

        foreach ($report['projectRows'] as $row) {

            $budget = $row['budget'];

            $summaryRows[] = [

                'budget' =>
                    $budget,

                'budget_id' =>
                    $budget->id,

                'project_id' =>
                    $budget->project_id,

                'rab' =>
                    $budget->budget_number,

                'project_name' =>
                    $row['project_name'],

                'unit' =>
                    $row['unit_codes'],

                'unit_codes' =>
                    $row['unit_codes'],

                'unit_count' =>
                    $row['unit_count'],

                'start_date' =>
                    $budget->project?->start_date,

                'end_date' =>
                    $budget->project?->end_date,

                'budget_cents' =>
                    $row['budget_cents'],

                'actual_cents' =>
                    $row['actual_cents'],

                'variance_cents' =>
                    $row['variance_cents'],

                'usage_percentage' =>
                    $row['usage_percentage'],

                'unbudgeted_cents' =>
                    $row['unbudgeted_cents'],

                'unbudgeted_count' =>
                    $row['unbudgeted_count'],

                'prior_revision_cents' =>
                    $row['prior_revision_cents'],

                'count' =>
                    $row['transaction_count'],

                'transaction_count' =>
                    $row['transaction_count'],

                'over' =>
                    $row['over'],

                'status' =>
                    $row['over']
                        ? 'Overbudget'
                        : (
                            $row['transaction_count'] > 0
                                ? 'Dalam anggaran'
                                : 'Belum ada realisasi'
                        ),

                'detail_cents' =>
                    $row['detail_cents'],

                'data_difference_cents' =>
                    $row['data_difference_cents'],

                'budget_difference_cents' =>
                    $row['budget_difference_cents'],

                'transaction_mismatch_count' =>
                    $row['transaction_mismatch_count'],

                'is_balanced' =>
                    $row['is_balanced'],

            ];
        }

        $activeProjectCount = count(
            array_filter(
                $summaryRows,
                fn ($row) =>
                    $row['transaction_count'] > 0
            )
        );

        /*
        |--------------------------------------------------------------------------
        | RETURN VIEW
        |--------------------------------------------------------------------------
        */

        return view(
            'provesta.reports.realization-index',
            $this->common($filters) + [

                /*
                |--------------------------------------------------------------------------
                | DATA UTAMA LAPORAN REALISASI BARU
                |--------------------------------------------------------------------------
                */

                'transactionRows' =>
                    $transactionRows,

                'detailRows' =>
                    $detailRows,

                'realizedProjectRows' =>
                    $projectRows,

                'realizedCategoryRows' =>
                    $categoryRows,

                'monthlyRows' =>
                    $monthlyRows,

                'realizationCount' =>
                    $transactionCount,

                'realizationDetailCount' =>
                    $detailCount,

                'realizedProjectCount' =>
                    $projectCount,

                'realizationTotalCents' =>
                    $totalCents,

                'realizationDetailTotalCents' =>
                    $totalDetailCents,

                'realizationUnbudgetedCents' =>
                    $unbudgetedCents,

                'realizationUnbudgetedCount' =>
                    $unbudgetedCount,

                'realizationUnbudgetedRows' =>
                    $unbudgetedRows,

                'realizationMismatchCount' =>
                    $mismatchCount,

                'realizationDifferenceCents' =>
                    $dataDifferenceCents,

                'realizationIsBalanced' =>
                    $isBalanced,

                /*
                |--------------------------------------------------------------------------
                | KOMPATIBILITAS BLADE SEBELUMNYA
                |--------------------------------------------------------------------------
                */

                'summaryRows' =>
                    $summaryRows,

                'count' =>
                    array_sum(
                        array_column(
                            $summaryRows,
                            'transaction_count'
                        )
                    ),

                'transactionCount' =>
                    array_sum(
                        array_column(
                            $summaryRows,
                            'transaction_count'
                        )
                    ),

                'projectCount' =>
                    $report['projectCount'],

                'activeProjectCount' =>
                    $activeProjectCount,

                'inactiveProjectCount' =>
                    count($summaryRows)
                    - $activeProjectCount,

                'totalCents' =>
                    $report['actualTotal'],

                'budgetCents' =>
                    $report['budgetTotal'],

                'varianceCents' =>
                    $report['varianceTotal'],

                'usagePercentage' =>
                    $report['usagePercentage'],

                'unbudgetedCents' =>
                    $report['unbudgetedTotal'],

                'unbudgetedCount' =>
                    $report['unbudgetedCount'],

                'priorRevisionCents' =>
                    $report['priorRevisionTotal'],

                'overProjectCount' =>
                    $report['overProjectCount'],

                'withinBudgetProjectCount' =>
                    $report['withinBudgetProjectCount'],

                'mismatchProjectCount' =>
                    count(
                        array_filter(
                            $summaryRows,
                            fn ($row) =>
                                !$row['is_balanced']
                        )
                    ),

                'categoryRows' =>
                    $report['categoryRows'],

                'unbudgetedRows' =>
                    $report['unbudgetedRows'],

                'priorRevisionRows' =>
                    $report['priorRevisionRows'],

            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN PENYIMPANGAN ANGGARAN
    |--------------------------------------------------------------------------
    */

    public function exceptions(
        ReportFilterRequest $request
    ): View
    {
        $filters = $request->validated();

        $report = $this->varianceService
            ->overview($filters);

        return view(
            'provesta.reports.budget-exceptions',
            $this->common($filters) + $report
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DATA FILTER UMUM
    |--------------------------------------------------------------------------
    */

    private function common(
        array $filters
    ): array
    {
        return [

            'filters' => $filters,

            'units' => Unit::query()
                ->orderBy('code')
                ->get(['id', 'code']),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER UNIT BERDASARKAN KEANGGOTAAN PROYEK
    |--------------------------------------------------------------------------
    */

    private function projectUnit(
        Builder $q,
        array $filters
    ): void
    {
        if (empty($filters['unit_id'])) {

            return;
        }

        $unitId = (int) $filters['unit_id'];

        $q->where(
            function (Builder $query) use ($unitId) {

                $query->whereHas(
                    'project.units',
                    fn (Builder $units) =>
                        $units->where(
                            'units.id',
                            $unitId
                        )
                );

                $query->orWhere(
                    function (Builder $legacy) use ($unitId) {

                        $legacy
                            ->whereNull('project_id')
                            ->where(
                                'unit_id',
                                $unitId
                            );
                    }
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER TANGGAL
    |--------------------------------------------------------------------------
    */

    private function dates(
        Builder $q,
        string $field,
        array $filters
    ): void
    {
        if (!empty($filters['from'])) {

            $q->whereDate(
                $field,
                '>=',
                $filters['from']
            );
        }

        if (!empty($filters['to'])) {

            $q->whereDate(
                $field,
                '<=',
                $filters['to']
            );
        }
    }
}