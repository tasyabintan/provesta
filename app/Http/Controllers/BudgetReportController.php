<?php
namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Budget;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Models\Unit;
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class BudgetReportController extends Controller
{
    public function budgets(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $q = Budget::query()->with('unit');
        $this->unit($q, $filters);
        // Periode laporan RAB berdasarkan tanggal pembuatan draft (created_at).
        $this->dates($q, 'created_at', $filters);
        $rows = (clone $q)->orderByDesc('id')->paginate(15)->withQueryString();
        return view('provesta.reports.budget-index', $this->common($filters) + [
            'rows' => $rows,
            'count' => (clone $q)->count(),
            'approvedCount' => (clone $q)->where('status','approved')->count(),
            'approvedTotal' => (string) (clone $q)->where('status','approved')->sum('total_amount'),
        ]);
    }

    public function realizations(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $q = CostRealization::query()->with(['unit', 'budget']);
        $this->unit($q, $filters);
        $this->dates($q, 'realization_date', $filters);
        $records = $q->orderBy('budget_id')->orderBy('id')->get();
        $groups = [];
        foreach ($records as $record) {
            $key = $record->budget_id ?? 'tanpa-rab-'.$record->unit_id;
            if (!isset($groups[$key])) {
                $budgetCents = $record->budget ? DecimalAmount::cents((string)$record->budget->total_amount) : 0;
                $groups[$key] = [
                    'rab' => $record->budget?->budget_number ?? 'Tanpa RAB',
                    'unit' => $record->unit?->code ?? '-',
                    'budget_cents' => $budgetCents,
                    'actual_cents' => 0,
                    'count' => 0,
                ];
            }
            $groups[$key]['actual_cents'] += DecimalAmount::cents((string)$record->total_amount);
            $groups[$key]['count']++;
        }
        return view('provesta.reports.realization-index', $this->common($filters) + [
            'summaryRows' => array_values($groups),
            'count' => $records->count(),
            'totalCents' => array_sum(array_column($groups, 'actual_cents')),
            'budgetCents' => array_sum(array_column($groups, 'budget_cents')),
        ]);
    }

    public function exceptions(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        // Anggaran yang disetujui saja. Semua revisi ditampilkan terpisah agar tidak menggabungkan versi.
        $budgets = Budget::query()->with(['unit','details.material'])
            ->where('status','approved')->when(isset($filters['unit_id']), fn ($q) => $q->where('unit_id', $filters['unit_id']))
            ->orderBy('id')->get();
        $budgetIds = $budgets->pluck('id')->all();
        // Filter periode pada realisasi saja. RAB tetap acuan nominal utuh, tidak dipotong menurut periode.
        $lines = CostRealizationDetail::query()->with('costRealization')
            ->whereHas('costRealization', function (Builder $q) use ($budgetIds, $filters): void {
                $q->whereIn('budget_id', $budgetIds);
                $this->dates($q, 'realization_date', $filters);
            })->get();
        $actualByDetail = [];
        foreach ($lines as $line) {
            $id = $line->budget_detail_id;
            if ($id === null) { continue; }
            $actualByDetail[$id] = ($actualByDetail[$id] ?? 0) + DecimalAmount::cents((string)$line->total_amount);
        }
        $rows = [];
        foreach ($budgets as $budget) {
            foreach ($budget->details as $detail) {
                $limit = DecimalAmount::cents((string)$detail->total_amount);
                $actual = $actualByDetail[$detail->id] ?? 0;
                $rows[] = [
                    'budget' => $budget, 'detail' => $detail,
                    'budget_cents' => $limit, 'actual_cents' => $actual,
                    'variance_cents' => $limit - $actual, 'over' => $actual > $limit,
                ];
            }
        }
        $over = array_values(array_filter($rows, fn ($line) => $line['over']));
        $budgetTotal = array_sum(array_column($rows,'budget_cents'));
        $actualTotal = array_sum(array_column($rows,'actual_cents'));
        return view('provesta.reports.budget-exceptions', $this->common($filters) + [
            'rows' => $rows, 'overRows' => $over, 'budgetTotal' => $budgetTotal,
            'actualTotal' => $actualTotal, 'overCount' => count($over),
        ]);
    }

    private function common(array $filters): array
    {
        return ['filters'=>$filters,'units'=>Unit::query()->orderBy('code')->get(['id','code'])];
    }
    private function unit(Builder $q, array $filters): void
    {
        if (isset($filters['unit_id'])) $q->where('unit_id', $filters['unit_id']);
    }
    private function dates(Builder $q, string $field, array $filters): void
    {
        if (isset($filters['from'])) $q->whereDate($field, '>=', $filters['from']);
        if (isset($filters['to'])) $q->whereDate($field, '<=', $filters['to']);
    }
}
