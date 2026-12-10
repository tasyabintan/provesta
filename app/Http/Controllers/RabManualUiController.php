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
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RabManualUiController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgets,
        private readonly RealizationService $realizations,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('budgets.view'), 403);
        $query = Budget::query()->with('unit')->latest('id');
        if ($request->filled('unit_id')) {
            $unitId = $request->integer('unit_id');
            $query->where('unit_id', $unitId);
        }
        return view('provesta.rab.index', [
            'budgets' => $query->paginate(10)->withQueryString(),
            'units' => Unit::orderBy('code')->get(['id', 'code']),
            'canManage' => $request->user()->can('budgets.manage'),
        ]);
    }

    public function store(CreateBudgetRequest $request): RedirectResponse
    {
        $budget = $this->budgets->create($request->user(), $request->validated());
        return redirect()->route('provesta.rab.show', $budget)->with('success', 'RAB Submitted berhasil dibuat. Lengkapi komponen sebelum disetujui Owner.');
    }

    public function show(Request $request, Budget $budget): View
    {
        abort_unless($request->user()->can('budgets.view'), 403);
        $budget->load(['unit', 'details.material', 'creator', 'approver']);
        $actualCents = $this->actualCents($budget);
        $budgetCents = DecimalAmount::cents((string) $budget->total_amount);
        return view('provesta.rab.show', [
            'budget' => $budget,
            'materials' => Material::orderBy('name')->get(['id', 'name', 'unit_name']),
            'canManage' => $request->user()->can('budgets.manage'),
            'actualCents' => $actualCents,
            'budgetCents' => $budgetCents,
        ]);
    }

    public function addDetail(AddBudgetDetailRequest $request, Budget $budget): RedirectResponse
    {
        $this->budgets->addDetail($request->user(), $budget, $request->validated());
        return redirect()->route('provesta.rab.show', $budget)->with('success', 'Komponen RAB tersimpan.');
    }

    public function deleteDetail(Request $request, Budget $budget, BudgetDetail $detail): RedirectResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        abort_unless($detail->budget_id === $budget->id, 404);
        $this->budgets->removeDetail($request->user(), $detail);
        return redirect()->route('provesta.rab.show', $budget)->with('success', 'Komponen RAB dihapus.');
    }

    public function submit(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        $this->budgets->submit($request->user(), $budget);
        return redirect()->route('provesta.rab.show', $budget)->with('success', 'RAB sudah berstatus Submitted dan dapat diperiksa Owner.');
    }

    public function realizations(Request $request): View
    {
        abort_unless($request->user()->can('realizations.view'), 403);
        $approvedBudgets = Budget::with(['unit', 'details.material'])
            ->where('status', 'approved')->where('is_locked', true)->latest('id')->get();
        $componentMap = $approvedBudgets->mapWithKeys(fn (Budget $b) => [
            $b->id => $b->details->map(fn (BudgetDetail $d) => [
                'id' => $d->id,
                'label' => ($d->work_component ?: 'Komponen').' — '.($d->material?->name ?: 'Material'),
            ])->values()->all(),
        ])->all();
        return view('provesta.rab.realizations', [
            'records' => CostRealization::with(['unit', 'budget', 'details'])->latest('id')->paginate(10),
            'approvedBudgets' => $approvedBudgets,
            'componentMap' => $componentMap,
            'oldDetailId' => old('details.0.budget_detail_id'),
            'canManage' => $request->user()->can('realizations.manage'),
        ]);
    }

    public function storeRealization(RecordRealizationRequest $request): RedirectResponse
    {
        $realization = $this->realizations->record($request->user(), $request->validated());
        return redirect()->route('provesta.rab.realizations')->with('success', 'Realisasi '.$realization->realization_number.' berhasil dicatat. Pencatatan jurnal pembangunan belum diaktifkan.');
    }

    public function variance(Request $request, Budget $budget): View
    {
        abort_unless($request->user()->can('realizations.view'), 403);
        $budget->load(['unit', 'details.material']);
        $records = CostRealization::with('details')->where('budget_id', $budget->id)->orderBy('realization_date')->get();
        $actualByDetail = [];
        $actualCents = 0;
        foreach ($records as $record) {
            foreach ($record->details as $line) {
                $cents = DecimalAmount::cents((string) $line->total_amount);
                $actualByDetail[$line->budget_detail_id] = ($actualByDetail[$line->budget_detail_id] ?? 0) + $cents;
                $actualCents += $cents;
            }
        }
        return view('provesta.rab.variance', [
            'budget' => $budget,
            'records' => $records,
            'actualByDetail' => $actualByDetail,
            'actualCents' => $actualCents,
            'budgetCents' => DecimalAmount::cents((string) $budget->total_amount),
        ]);
    }

    private function actualCents(Budget $budget): int
    {
        $sum = 0;
        foreach (CostRealization::where('budget_id', $budget->id)->pluck('total_amount') as $amount) {
            $sum += DecimalAmount::cents((string) $amount);
        }
        return $sum;
    }
}
