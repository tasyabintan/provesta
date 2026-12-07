<?php
namespace App\Http\Controllers;
use App\Models\CostRealization;
use Illuminate\Http\Request;
class ProvestaRealizationDetailController extends Controller {
    public function show(Request $request, CostRealization $realization) {
        abort_unless($request->user()?->can('realizations.view'),403);
        $realization->load(['budget.unit','details.material','details.budgetDetail']);
        return view('provesta.rev7.realization-show',compact('realization'));
    }
}
