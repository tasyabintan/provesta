<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RabApprovalUiController extends Controller
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function approve(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Owner'), 403);
        // BudgetService checks submitted state and locks the row in a transaction.
        $this->budgets->approve($request->user(), $budget);
        return redirect()->route('provesta.rab.show', $budget)
            ->with('success', 'RAB berhasil disetujui dan dikunci.');
    }
}
