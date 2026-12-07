<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\CostRealization;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceReadController extends Controller
{
    public function budgets(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('budgets.view'), 403);
        return response()->json(Budget::query()->with(['unit', 'details.material'])->latest('id')->paginate(15));
    }

    public function realizations(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('realizations.view'), 403);
        return response()->json(CostRealization::query()->with(['unit', 'budget', 'details.material'])->latest('id')->paginate(15));
    }

    public function journals(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('journals.view'), 403);
        return response()->json(Journal::query()->with(['details.account'])->latest('id')->paginate(15));
    }
}
