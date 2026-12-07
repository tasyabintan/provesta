<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateAiEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('budgets.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'context' => ['required', 'string', 'min:10', 'max:2000'],
            'material_ids' => ['required', 'array', 'min:1', 'max:20'],
            'material_ids.*' => ['required', 'integer', 'distinct', Rule::exists('materials', 'id')->whereNull('deleted_at')],
        ];
    }
}
