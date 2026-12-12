<?php

namespace App\Http\Controllers;

use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProvestaRealizationDetailController extends Controller
{
    public function show(
        Request $request,
        CostRealization $realization
    ): View
    {
        // Hak akses existing tetap dipertahankan.

        abort_unless(
            $request->user()?->can('realizations.view'),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | RELASI REALISASI BIAYA
        |--------------------------------------------------------------------------
        */

        $realization->load([
            'unit',
            'budget.unit',
            'budget.project.units',
            'details.material',
            'details.budgetDetail',
            'details.unit',
            'recorder',
        ]);

        /*
        |--------------------------------------------------------------------------
        | PENGELOMPOKAN KATEGORI BIAYA
        |--------------------------------------------------------------------------
        */

        $costTypes = BudgetDetail::COST_TYPES;

        $groupedDetails = $realization->details
            ->groupBy('cost_type');

        $categories = [];

        $budgetedCents = 0;

        $unbudgetedCents = 0;

        $unbudgetedCount = 0;

        $totalDetailCents = 0;

        foreach ($costTypes as $key => $label) {

            $details = $groupedDetails->get(
                $key,
                collect()
            );

            $subtotalCents = 0;

            foreach ($details as $detail) {

                $amountCents = DecimalAmount::cents(
                    (string) $detail->total_amount
                );

                $subtotalCents += $amountCents;

                if ($detail->is_unbudgeted) {

                    $unbudgetedCents += $amountCents;

                    $unbudgetedCount++;

                } else {

                    $budgetedCents += $amountCents;

                }
            }

            $categories[$key] = [

                'label' => $label,

                'details' => $details,

                'subtotal_cents' => $subtotalCents,

            ];

            $totalDetailCents += $subtotalCents;
        }

        /*
        |--------------------------------------------------------------------------
        | KATEGORI HISTORIS DI LUAR MASTER
        |--------------------------------------------------------------------------
        */

        foreach ($groupedDetails as $key => $details) {

            if (array_key_exists($key, $costTypes)) {

                continue;
            }

            $subtotalCents = 0;

            foreach ($details as $detail) {

                $amountCents = DecimalAmount::cents(
                    (string) $detail->total_amount
                );

                $subtotalCents += $amountCents;

                if ($detail->is_unbudgeted) {

                    $unbudgetedCents += $amountCents;

                    $unbudgetedCount++;

                } else {

                    $budgetedCents += $amountCents;
                }
            }

            $categories[$key] = [

                'label' => 'Kategori Tidak Dikenal',

                'details' => $details,

                'subtotal_cents' => $subtotalCents,

            ];

            $totalDetailCents += $subtotalCents;
        }

        /*
        |--------------------------------------------------------------------------
        | TOTAL REALISASI
        |--------------------------------------------------------------------------
        */

        $totalCents = DecimalAmount::cents(
            (string) $realization->total_amount
        );

        $differenceCents =
            $totalCents - $totalDetailCents;

        $isBalanced =
            $differenceCents === 0;

        /*
        |--------------------------------------------------------------------------
        | INFORMASI PROYEK
        |--------------------------------------------------------------------------
        */

        $project = $realization->budget?->project;

        $projectName = $realization->project_name;

        $projectUnitCodes =
            $realization->project_unit_codes;

        /*
        |--------------------------------------------------------------------------
        | DATA UNTUK DOKUMEN REALISASI
        |--------------------------------------------------------------------------
        */

        return view(
            'provesta.rev7.realization-show',
            [

                'realization' => $realization,

                'project' => $project,

                'projectName' => $projectName,

                'projectUnitCodes' => $projectUnitCodes,

                'costTypes' => $costTypes,

                'categories' => $categories,

                'budgetedCents' => $budgetedCents,

                'unbudgetedCents' => $unbudgetedCents,

                'unbudgetedCount' => $unbudgetedCount,

                'totalCents' => $totalCents,

                'totalDetailCents' => $totalDetailCents,

                'differenceCents' => $differenceCents,

                'isBalanced' => $isBalanced,

            ]
        );
    }
}