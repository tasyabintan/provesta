<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddBudgetDetailRequest;
use App\Http\Requests\CreateBudgetRequest;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Services\BudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetManagementController extends Controller
{
    public function __construct(private readonly BudgetService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('budgets.view'), 403);
        return response()->json(Budget::with('unit')->latest('id')->paginate(15));
    }

    public function show(Request $request, Budget $budget): JsonResponse
    {
        abort_unless($request->user()->can('budgets.view'), 403);
        return response()->json($budget->load(['unit', 'details.material', 'estimates', 'costRealizations']));
    }

    public function store(CreateBudgetRequest $request): JsonResponse
    {
        return response()->json($this->service->create($request->user(), $request->validated()), 201);
    }

    public function addDetail(AddBudgetDetailRequest $request, Budget $budget): JsonResponse
    {
        return response()->json($this->service->addDetail($request->user(), $budget, $request->validated()), 201);
    }

    public function deleteDetail(Request $request, Budget $budget, BudgetDetail $detail): JsonResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        abort_unless($detail->budget_id === $budget->id, 404);
        $this->service->removeDetail($request->user(), $detail);
        return response()->json(['message' => 'Komponen berhasil dihapus.']);
    }

    public function submit(Request $request, Budget $budget): JsonResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        return response()->json($this->service->submit($request->user(), $budget));
    }

    public function approve(Request $request, Budget $budget): JsonResponse
    {
        abort_unless($request->user()->hasRole('Owner'), 403);
        return response()->json($this->service->approve($request->user(), $budget));
    }

    public function revise(Request $request, Budget $budget): JsonResponse
    {
        abort_unless($request->user()->can('budgets.manage'), 403);
        return response()->json($this->service->revise($request->user(), $budget), 201);
    }
}
