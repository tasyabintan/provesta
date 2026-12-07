<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddBudgetDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('budgets.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'material_id' => ['required', 'integer', Rule::exists('materials', 'id')->whereNull('deleted_at')],
            'work_component' => ['required', 'string', 'max:255'],
            'period' => ['nullable', 'string', 'max:30'],
            'quantity' => ['required', 'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/'],
            'unit_price' => ['required', 'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/'],
        ];
    }
}
