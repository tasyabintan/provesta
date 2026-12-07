<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordRealizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('realizations.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'budget_id' => ['required', 'integer', Rule::exists('budgets', 'id')],
            'realization_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'details' => ['required', 'array', 'min:1', 'max:100'],
            'details.*.budget_detail_id' => ['required', 'integer', 'distinct', Rule::exists('budget_details', 'id')],
            'details.*.quantity' => ['required', 'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/'],
            'details.*.unit_price' => ['required', 'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/'],
        ];
    }
}
