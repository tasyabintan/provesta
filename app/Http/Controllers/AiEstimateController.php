<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateAiEstimateRequest;
use App\Models\AiEstimateHistory;
use App\Models\Budget;
use App\Services\AiBudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiEstimateController extends Controller
{
    public function __construct(private readonly AiBudgetService $service) {}

    public function store(CreateAiEstimateRequest $request, Budget $budget): JsonResponse
    {
        $estimate = $this->service->estimate($request->user(), $budget, $request->validated());
        return response()->json($estimate, $estimate->status === 'failed' ? 503 : 202);
    }

    public function review(Request $request, Budget $budget, AiEstimateHistory $estimate): JsonResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        abort_unless($estimate->budget_id === $budget->id, 404);
        return response()->json($this->service->review($request->user(), $estimate));
    }
}
