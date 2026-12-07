<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordRealizationRequest;
use App\Models\Budget;
use App\Models\CostRealization;
use App\Services\RealizationService;
use App\Support\DecimalAmount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RealizationManagementController extends Controller
{
    public function __construct(private readonly RealizationService $service) {}

    public function store(RecordRealizationRequest $request): JsonResponse
    {
        return response()->json($this->service->record($request->user(), $request->validated()), 201);
    }

    public function report(Request $request, Budget $budget): JsonResponse
    {
        abort_unless($request->user()->can('realizations.view'), 403);
        $budget->load('details');
        $realizations = CostRealization::query()->where('budget_id', $budget->id)
            ->with('details')->orderBy('id')->get();
        $budgetCents = DecimalAmount::cents((string) $budget->total_amount);
        $actualCents = 0;
        foreach ($realizations as $realization) {
            $actualCents += DecimalAmount::cents((string) $realization->total_amount);
        }
        $varianceCents = $budgetCents - $actualCents;
        return response()->json([
            'budget_id' => $budget->id, 'unit_id' => $budget->unit_id,
            'budget_total' => DecimalAmount::format($budgetCents),
            'realization_total' => DecimalAmount::format($actualCents),
            'variance' => ($varianceCents < 0 ? '-' : '').DecimalAmount::format(abs($varianceCents)),
            'is_over_budget' => $actualCents > $budgetCents,
            'realizations' => $realizations,
        ]);
    }
}
