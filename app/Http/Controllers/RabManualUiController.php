<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddBudgetDetailRequest;
use App\Http\Requests\CreateBudgetRequest;
use App\Http\Requests\RecordRealizationRequest;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Models\Material;
use App\Models\Unit;
use App\Services\BudgetService;
use App\Services\RealizationService;
use App\Services\BudgetVarianceService;
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RabManualUiController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgets,
        private readonly RealizationService $realizations,
        private readonly BudgetVarianceService $varianceService,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | DAFTAR RAB PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        abort_unless(
            $request->user()->can('budgets.view'),
            403
        );

        $query = Budget::query()
            ->with(['unit', 'project.units'])
            ->latest('id');

        if ($request->filled('unit_id')) {

            $unitId = $request->integer('unit_id');

            $query->where(function ($q) use ($unitId) {

                $q->whereHas(
                    'project.units',
                    function ($unitQuery) use ($unitId) {

                        $unitQuery->where(
                            'units.id',
                            $unitId
                        );

                    }
                )->orWhere(
                    function ($legacyQuery) use ($unitId) {

                        $legacyQuery
                            ->whereNull('project_id')
                            ->where('unit_id', $unitId);

                    }
                );
            });
        }

        $units = Unit::orderBy('code')
            ->get([
                'id',
                'code',
                'construction_status',
            ]);

        $eligibleUnits = Unit::eligibleForBudget()
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'type',
                'construction_status',
            ]);

        return view('provesta.rab.index', [

            'budgets' => $query
                ->paginate(10)
                ->withQueryString(),

            'units' => $units,

            'eligibleUnits' => $eligibleUnits,

            'excludedUnitCount' =>
                $units->count()
                - $eligibleUnits->count(),

            'canManage' =>
                $request->user()->can('budgets.manage'),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MEMBUAT RAB PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function store(
        CreateBudgetRequest $request
    ): RedirectResponse
    {
        $budget = $this->budgets->create(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('provesta.rab.show', $budget)
            ->with(
                'success',
                'RAB pembangunan berhasil dibuat. Lengkapi komponen anggaran sebelum disetujui Owner.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL RAB PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        Budget $budget
    ): View
    {
        abort_unless(
            $request->user()->can('budgets.view'),
            403
        );

        $budget->load([
            'unit',
            'project.units',
            'details.material',
            'details.unit',
            'creator',
            'approver',
        ]);

        $actualCents = $this->actualCents($budget);

        $budgetCents = DecimalAmount::cents(
            (string) $budget->total_amount
        );

        return view('provesta.rab.show', [

            'budget' => $budget,

            'materials' => Material::orderBy('name')
                ->get([
                    'id',
                    'name',
                    'unit_name',
                    'reference_price',
                ]),

            'projectUnits' =>
                $budget->project?->units ?? collect(),

            'costTypes' => BudgetDetail::COST_TYPES,

            'canManage' =>
                $request->user()->can('budgets.manage'),

            'actualCents' => $actualCents,

            'budgetCents' => $budgetCents,

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH KOMPONEN RAB
    |--------------------------------------------------------------------------
    */

    public function addDetail(
        AddBudgetDetailRequest $request,
        Budget $budget
    ): RedirectResponse
    {
        $this->budgets->addDetail(
            $request->user(),
            $budget,
            $request->validated()
        );

        return redirect()
            ->route('provesta.rab.show', $budget)
            ->with(
                'success',
                'Komponen RAB pembangunan berhasil disimpan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS KOMPONEN RAB
    |--------------------------------------------------------------------------
    */

    public function deleteDetail(
        Request $request,
        Budget $budget,
        BudgetDetail $detail
    ): RedirectResponse
    {
        abort_unless(
            $request->user()->can('budgets.manage'),
            403
        );

        abort_unless(
            $detail->budget_id === $budget->id,
            404
        );

        $this->budgets->removeDetail(
            $request->user(),
            $detail
        );

        return redirect()
            ->route('provesta.rab.show', $budget)
            ->with(
                'success',
                'Komponen RAB dihapus.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | SUBMIT RAB
    |--------------------------------------------------------------------------
    */

    public function submit(
        Request $request,
        Budget $budget
    ): RedirectResponse
    {
        abort_unless(
            $request->user()->can('budgets.manage'),
            403
        );

        $this->budgets->submit(
            $request->user(),
            $budget
        );

        return redirect()
            ->route('provesta.rab.show', $budget)
            ->with(
                'success',
                'RAB sudah berstatus Submitted dan dapat diperiksa Owner.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN REALISASI BIAYA PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function realizations(Request $request): View
    {
        abort_unless(
            $request->user()->can('realizations.view'),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | RAB APPROVED
        |--------------------------------------------------------------------------
        */

        $approvedBudgets = Budget::with([
            'unit',
            'project.units',
            'details.material',
            'details.unit',
        ])
            ->whereNotNull('project_id')
            ->where('status', 'approved')
            ->where('is_locked', true)
            ->orderByDesc('revision_number')
            ->orderByDesc('id')
            ->get()
            ->unique('project_id')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | PROYEK YANG DIPILIH
        |--------------------------------------------------------------------------
        */

        $selectedBudgetId = (int) old(
            'budget_id',
            $request->input(
                'budget_id',
                $approvedBudgets->first()?->id ?? 0
            )
        );

        $selectedBudget = $approvedBudgets
            ->firstWhere('id', $selectedBudgetId);

        if (!$selectedBudget) {

            $selectedBudget = $approvedBudgets->first();

        }

        $selectedBudgetId = $selectedBudget?->id;

        /*
        |--------------------------------------------------------------------------
        | MASTER MATERIAL
        |--------------------------------------------------------------------------
        */

        $materials = Material::orderBy('name')
            ->get([
                'id',
                'name',
                'unit_name',
                'reference_price',
            ]);

        /*
        |--------------------------------------------------------------------------
        | MAPPING KOMPONEN RAB
        |--------------------------------------------------------------------------
        */

        $componentMap = $approvedBudgets
            ->mapWithKeys(fn (Budget $b) => [

                $b->id => $b->details
                    ->map(fn (BudgetDetail $d) => [

                        'id' => $d->id,

                        'label' =>
                            ($d->work_component ?: 'Komponen')
                            . ' — '
                            . $d->item_label
                            . ' — '
                            . $d->allocation_label,

                        'cost_type' =>
                            $d->cost_type,

                        'cost_type_label' =>
                            $d->cost_type_label,

                        'material_id' =>
                            $d->material_id,

                        'item_name' =>
                            $d->item_label,

                        'work_component' =>
                            $d->work_component,

                        'unit_id' =>
                            $d->unit_id,

                        'unit_name' =>
                            $d->unit_label,

                        'allocation_label' =>
                            $d->allocation_label,

                        'quantity' =>
                            $d->quantity,

                        'unit_price' =>
                            $d->unit_price,

                        'total_amount' =>
                            $d->total_amount,

                    ])
                    ->values()
                    ->all(),

            ])
            ->all();

        /*
        |--------------------------------------------------------------------------
        | MAPPING UNIT PROYEK
        |--------------------------------------------------------------------------
        */

        $projectUnitMap = $approvedBudgets
            ->mapWithKeys(fn (Budget $b) => [

                $b->id => $b->project->units
                    ->map(fn (Unit $unit) => [

                        'id' => $unit->id,

                        'code' => $unit->code,

                    ])
                    ->values()
                    ->all(),

            ])
            ->all();

        /*
        |--------------------------------------------------------------------------
        | MAPPING MASTER MATERIAL
        |--------------------------------------------------------------------------
        */

        $materialMap = $materials
            ->map(fn (Material $material) => [

                'id' => $material->id,

                'name' => $material->name,

                'unit_name' => $material->unit_name,

                'reference_price' =>
                    $material->reference_price,

            ])
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | INISIALISASI MONITORING ANGGARAN
        |--------------------------------------------------------------------------
        */

        $budgetCents = 0;

        $actualCents = 0;

        $unbudgetedCents = 0;

        $unbudgetedCount = 0;

        $actualByDetail = [];

        $categorySummary = [];

        foreach (
            BudgetDetail::COST_TYPES as $key => $label
        ) {

            $categorySummary[$key] = [

                'label' => $label,

                'budget_cents' => 0,

                'actual_cents' => 0,

                'unbudgeted_cents' => 0,

                'difference_cents' => 0,

                'percentage' => 0,

                'is_over_budget' => false,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | ANGGARAN DAN REALISASI PROYEK
        |--------------------------------------------------------------------------
        */

        if ($selectedBudget) {

            $budgetCents = DecimalAmount::cents(
                (string) $selectedBudget->total_amount
            );

            foreach (
                $selectedBudget->details as $detail
            ) {

                $costType = $detail->cost_type;

                if (
                    isset($categorySummary[$costType])
                ) {

                    $categorySummary[$costType]
                        ['budget_cents'] +=
                            DecimalAmount::cents(
                                (string) $detail->total_amount
                            );
                }
            }

            $projectRealizations =
                CostRealization::forProject(
                    $selectedBudget->project_id
                )
                    ->with('details')
                    ->lazyById(200);

            foreach (
                $projectRealizations as $realization
            ) {

                $actualCents += DecimalAmount::cents(
                    (string) $realization->total_amount
                );

                foreach (
                    $realization->details as $line
                ) {

                    $lineCents = DecimalAmount::cents(
                        (string) $line->total_amount
                    );

                    $costType = $line->cost_type;

                    if (
                        isset($categorySummary[$costType])
                    ) {

                        $categorySummary[$costType]
                            ['actual_cents'] +=
                                $lineCents;
                    }

                    if (
                        $line->budget_detail_id === null
                    ) {

                        $unbudgetedCents += $lineCents;

                        $unbudgetedCount++;

                        if (
                            isset($categorySummary[$costType])
                        ) {

                            $categorySummary[$costType]
                                ['unbudgeted_cents'] +=
                                    $lineCents;
                        }

                    } else {

                        $detailId =
                            $line->budget_detail_id;

                        if (
                            !isset($actualByDetail[$detailId])
                        ) {

                            $actualByDetail[$detailId] = [

                                'quantity' => 0,

                                'actual_cents' => 0,

                            ];
                        }

                        $actualByDetail[$detailId]
                            ['quantity'] +=
                                (float) $line->quantity;

                        $actualByDetail[$detailId]
                            ['actual_cents'] +=
                                $lineCents;
                    }
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PENYIMPANGAN PER KATEGORI
        |--------------------------------------------------------------------------
        */

        foreach (
            $categorySummary as $key => $summary
        ) {

            $planned = $summary['budget_cents'];

            $actual = $summary['actual_cents'];

            $categorySummary[$key]
                ['difference_cents'] =
                    $planned - $actual;

            $categorySummary[$key]
                ['is_over_budget'] =
                    $actual > $planned;

            $categorySummary[$key]
                ['percentage'] =
                    $planned > 0
                        ? round(
                            ($actual / $planned) * 100,
                            2
                        )
                        : ($actual > 0 ? null : 0);
        }

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN ANGGARAN PROYEK
        |--------------------------------------------------------------------------
        */

        $remainingCents =
            $budgetCents - $actualCents;

        $usagePercentage =
            $budgetCents > 0
                ? round(
                    ($actualCents / $budgetCents) * 100,
                    2
                )
                : ($actualCents > 0 ? null : 0);

        $isOverBudget =
            $actualCents > $budgetCents;

        $overBudgetCents =
            max(0, $actualCents - $budgetCents);

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT REALISASI
        |--------------------------------------------------------------------------
        */

        $recordsQuery = CostRealization::with([
            'unit',
            'budget.project.units',
            'details.material',
            'details.unit',
            'details.budgetDetail',
            'recorder',
        ])
            ->latest('id');

        if ($selectedBudget) {

            $recordsQuery->forProject(
                $selectedBudget->project_id
            );
        }

        $records = $recordsQuery
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | DATA HALAMAN REALISASI
        |--------------------------------------------------------------------------
        */

        // Daftar material dari pembelian yang telah diposting.
        $purchaseMaterialMap = [];

        if ($request->user()->can('realizations.manage')) {

            $unreconciledMaterialIds =
                \App\Models\CostRealizationDetail::query()
                    ->where('cost_type', 'material')
                    ->whereNull('material_purchase_detail_id')
                    ->whereNotNull('material_id')
                    ->pluck('material_id')
                    ->unique()
                    ->all();

            $purchaseDetails =
                \App\Models\MaterialPurchaseDetail::query()
                    ->with([
                        'materialPurchase',
                        'material',
                        'realizationDetails',
                    ])
                    ->whereNotIn(
                        'material_id',
                        $unreconciledMaterialIds
                    )
                    ->whereHas('material')
                    ->whereIn(
                        'material_purchase_id',
                        \App\Models\Journal::query()
                            ->where(
                                'source_type',
                                \App\Models\MaterialPurchase::class
                            )
                            ->where('status', 'posted')
                            ->select('source_id')
                    )
                    ->orderBy('id')
                    ->get();

            foreach ($purchaseDetails as $purchaseDetail) {

                $purchase = $purchaseDetail->materialPurchase;

                if (!$purchase || !$purchase->purchase_date) {
                    continue;
                }

                $purchasedMills =
                    \App\Support\BudgetMath::quantityMills(
                        (string) $purchaseDetail->quantity
                    );

                $purchasedCents =
                    DecimalAmount::cents(
                        (string) $purchaseDetail->total_amount
                    );

                $usedMills = 0;
                $usedCents = 0;

                foreach ($purchaseDetail->realizationDetails as $usage) {

                    $usedMills +=
                        \App\Support\BudgetMath::quantityMills(
                            (string) $usage->quantity
                        );

                    $usedCents +=
                        DecimalAmount::cents(
                            (string) $usage->total_amount
                        );
                }

                $remainingMills =
                    $purchasedMills - $usedMills;

                $remainingCents =
                    $purchasedCents - $usedCents;

                if (
                    $remainingMills <= 0
                    || $remainingCents <= 0
                ) {
                    continue;
                }

                $remainingQuantity = sprintf(
                    '%d.%03d',
                    intdiv($remainingMills, 1000),
                    $remainingMills % 1000
                );

                $purchaseMaterialMap[] = [
                    'id' => $purchaseDetail->id,

                    'material_id' =>
                        $purchaseDetail->material_id,

                    'material_name' =>
                        $purchaseDetail->material?->name,

                    'unit_name' =>
                        $purchaseDetail->material?->unit_name,

                    'purchase_number' =>
                        $purchase->purchase_number,

                    'purchase_date' =>
                        $purchase->purchase_date->format('Y-m-d'),

                    'unit_price' =>
                        (string) $purchaseDetail->unit_price,

                    'remaining_quantity' =>
                        $remainingQuantity,

                    'remaining_cents' =>
                        (string) $remainingCents,
                ];
            }
        }

        return view('provesta.rab.realizations', [

            'records' => $records,

            'approvedBudgets' =>
                $approvedBudgets,

            'selectedBudget' =>
                $selectedBudget,

            'selectedBudgetId' =>
                $selectedBudgetId,

            'materials' =>
                $materials,

            'purchaseMaterialMap' => $purchaseMaterialMap,

            'materialMap' =>
                $materialMap,

            'componentMap' =>
                $componentMap,

            'projectUnitMap' =>
                $projectUnitMap,

            'costTypes' =>
                BudgetDetail::COST_TYPES,

            'categorySummary' =>
                $categorySummary,

            'actualByDetail' =>
                $actualByDetail,

            'budgetCents' =>
                $budgetCents,

            'actualCents' =>
                $actualCents,

            'remainingCents' =>
                $remainingCents,

            'usagePercentage' =>
                $usagePercentage,

            'isOverBudget' =>
                $isOverBudget,

            'overBudgetCents' =>
                $overBudgetCents,

            'unbudgetedCents' =>
                $unbudgetedCents,

            'unbudgetedCount' =>
                $unbudgetedCount,

            'oldDetailId' =>
                old('details.0.budget_detail_id'),

            'canManage' =>
                $request->user()->can(
                    'realizations.manage'
                ),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN REALISASI BIAYA
    |--------------------------------------------------------------------------
    */

    public function storeRealization(
        RecordRealizationRequest $request
    ): RedirectResponse
    {
        $data = $request->validated();

        foreach ($data['details'] as $index => $line) {

            if (!empty($line['budget_detail_id'])) {

                $detail = \App\Models\BudgetDetail::query()
                    ->where('budget_id', $data['budget_id'])
                    ->find($line['budget_detail_id']);

                $costType = $detail?->cost_type;

            } else {

                $costType = $line['cost_type'] ?? null;
            }

            if ($costType !== 'material') {

                throw \Illuminate\Validation\ValidationException::withMessages([
                    "details.$index.cost_type" =>
                        'Biaya nonmaterial dicatat melalui menu Pengeluaran - Biaya Pembangunan.',
                ]);
            }
        }

        $realization = $this->realizations->record(
            $request->user(),
            $data
        );

        return redirect()
            ->route('provesta.rab.realizations', [

                'budget_id' => $realization->budget_id,

            ])
            ->with(
                'success',
                'Realisasi '
                . $realization->realization_number
                . ' berhasil dicatat. '
                . 'Jurnal pembangunan telah diposting otomatis.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL PENYIMPANGAN ANGGARAN PER PROYEK
    |--------------------------------------------------------------------------
    */

    public function variance(
        Request $request,
        Budget $budget
    ): View|RedirectResponse
    {
        abort_unless(
            $request->user()->can('realizations.view'),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI FILTER PERIODE
        |--------------------------------------------------------------------------
        */

        $filters = $request->validate([

            'from' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:from',
            ],

        ]);

        $filters = array_filter(
            $filters,
            fn ($value) =>
                $value !== null && $value !== ''
        );

        /*
        |--------------------------------------------------------------------------
        | RAB APPROVED SEBAGAI ACUAN
        |--------------------------------------------------------------------------
        */

        $requestedBudget = $budget;

        $approvedBudget =
            $this->varianceService
                ->resolveApprovedBudget($budget);

        if (!$approvedBudget) {

            return redirect()
                ->route(
                    'provesta.rab.show',
                    $budget
                )
                ->with(
                    'error',
                    'Laporan penyimpangan tersedia setelah RAB disetujui Owner.'
                );
        }

        $budget = $approvedBudget;

        /*
        |--------------------------------------------------------------------------
        | PERHITUNGAN MELALUI SERVICE TERPUSAT
        |--------------------------------------------------------------------------
        */

        $analysis = $this->varianceService
            ->analyze(
                $budget,
                $filters
            );

        /*
        |--------------------------------------------------------------------------
        | KOMPATIBILITAS BLADE EXISTING
        |--------------------------------------------------------------------------
        */

        $actualByDetail = [];

        foreach (
            $analysis['actual_by_detail']
            as $detailId => $row
        ) {

            $actualByDetail[$detailId] =
                $row['actual_cents'];
        }

        $records = collect(
            $analysis['history_rows']
        )
            ->pluck('realization')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | DATA UNTUK LAPORAN DETAIL
        |--------------------------------------------------------------------------
        */

        return view('provesta.rab.variance', [

            'budget' =>
                $budget,

            'requestedBudget' =>
                $requestedBudget,

            'isDifferentBudgetVersion' =>
                $requestedBudget->id !== $budget->id,

            'analysis' =>
                $analysis,

            'filters' =>
                $filters,

            'project' =>
                $analysis['project'],

            'projectName' =>
                $analysis['project_name'],

            'projectUnitCodes' =>
                $analysis['unit_codes'],

            'projectUnitCount' =>
                $analysis['unit_count'],

            'records' =>
                $records,

            'historyRows' =>
                $analysis['history_rows'],

            'actualByDetail' =>
                $actualByDetail,

            'categorySummary' =>
                $analysis['category_summary'],

            'categoryRows' =>
                $analysis['category_rows'],

            'componentRows' =>
                $analysis['component_rows'],

            'overComponentRows' =>
                $analysis['over_component_rows'],

            'overComponentCount' =>
                $analysis['over_component_count'],

            'overCategoryRows' =>
                $analysis['over_category_rows'],

            'overCategoryCount' =>
                $analysis['over_category_count'],

            'unbudgetedRows' =>
                $analysis['unbudgeted_rows'],

            'unbudgetedCents' =>
                $analysis['unbudgeted_cents'],

            'unbudgetedCount' =>
                $analysis['unbudgeted_count'],

            'priorRevisionRows' =>
                $analysis['prior_revision_rows'],

            'priorRevisionCents' =>
                $analysis['prior_revision_cents'],

            'budgetCents' =>
                $analysis['budget_cents'],

            'actualCents' =>
                $analysis['actual_cents'],

            'varianceCents' =>
                $analysis['variance_cents'],

            'remainingCents' =>
                $analysis['variance_cents'],

            'usagePercentage' =>
                $analysis['usage_percentage'],

            'isOverBudget' =>
                $analysis['over'],

            'overBudgetCents' =>
                $analysis['over_budget_cents'],

            'transactionCount' =>
                $analysis['transaction_count'],

            'totalDetailCents' =>
                $analysis['detail_cents'],

            'dataDifferenceCents' =>
                $analysis['data_difference_cents'],

            'budgetDifferenceCents' =>
                $analysis['budget_difference_cents'],

            'transactionMismatchCount' =>
                $analysis['transaction_mismatch_count'],

            'isBalanced' =>
                $analysis['is_balanced'],

            'costTypes' =>
                BudgetDetail::COST_TYPES,

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL REALISASI RAB
    |--------------------------------------------------------------------------
    */

    private function actualCents(Budget $budget): int
    {
        $sum = 0;

        foreach (
            CostRealization::where(
                'budget_id',
                $budget->id
            )->pluck('total_amount') as $amount
        ) {

            $sum += DecimalAmount::cents(
                (string) $amount
            );
        }

        return $sum;
    }
}