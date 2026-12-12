<?php

namespace App\Services;

use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConstructionExpenseService
{
    public function __construct(
        private readonly RealizationService $realizations
    ) {}

    public function store(
        User $actor,
        array $input
    ): CostRealization
    {
        abort_unless(
            $actor->hasRole('Departemen Accounting')
            && $actor->can('realizations.manage'),
            403
        );

        $data = Validator::make($input, [

            'budget_id' => ['required', 'integer'],

            'budget_detail_id' => ['required', 'integer'],

            'expense_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',
            ],

            'unit_price' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/',
            ],

            'payment_method' => [
                'required',
                Rule::in(['tunai', 'transfer', 'kredit']),
            ],

            'reference_number' => [
                'required', 'string', 'max:255',
            ],

            'notes' => [
                'nullable', 'string', 'max:2000',
            ],

            'capitalization_confirmed' => [
                'required', 'accepted',
            ],

        ])->validate();

        return DB::transaction(function () use ($actor, $data) {

            $detail = BudgetDetail::query()
                ->where('budget_id', $data['budget_id'])
                ->whereIn('cost_type', [
                    'land_acquisition',
                    'labor',
                    'transportation',
                    'equipment_rental',
                    'other',
                ])
                ->find($data['budget_detail_id']);

            if (!$detail) {
                throw ValidationException::withMessages([
                    'budget_detail_id' =>
                        'Pilih biaya nonmaterial dari RAB terpilih.',
                ]);
            }

            // RealizationService melakukan validasi proyek,
            // RAB approved terbaru, unit, dan posting jurnal.

            return $this->realizations->record($actor, [

                'budget_id' => $data['budget_id'],

                'realization_date' => $data['expense_date'],

                'reference_number' => $data['reference_number'],

                'notes' => $data['notes'] ?? null,

                'details' => [[

                    'source_type' => 'budgeted',

                    'budget_detail_id' => $detail->id,

                    'quantity' => $data['quantity'],

                    'unit_price' => $data['unit_price'],

                    'payment_method' => $data['payment_method'],

                    'capitalization_confirmed' => true,
                ]],
            ]);

        }, 3);
    }
}