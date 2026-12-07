<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('budgets.manage') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:2000']];
    }
}
