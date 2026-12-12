<?php

namespace App\Http\Controllers;

use App\Services\ConstructionExpenseService;
use App\Services\OperatingExpenseService;
use Illuminate\Http\Request;

class ProvestaExpenseController extends Controller
{
    public function construction(
        Request $request,
        ConstructionExpenseService $service
    ) {
        $realization = $service->store(
            $request->user(),
            $request->all()
        );

        return redirect()
            ->route('provesta.rev7.purchases', ['tab' => 'construction'])
            ->with(
                'success',
                'Pengeluaran pembangunan berhasil dicatat sebagai realisasi '.
                $realization->realization_number.
                ' dan jurnal otomatis.'
            );
    }

    public function operating(
        Request $request,
        OperatingExpenseService $service
    ) {
        $expense = $service->store(
            $request->user(),
            $request->all()
        );

        return redirect()
            ->route('provesta.rev7.purchases', ['tab' => 'operating'])
            ->with(
                'success',
                'Beban operasional '.
                $expense->expense_number.
                ' berhasil dicatat dan diposting.'
            );
    }
}