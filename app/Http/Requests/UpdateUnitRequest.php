<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('units.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('units', 'code')->ignore($this->route('unit'))],
            'type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'sale_price' => ['sometimes', 'required', 'numeric', 'gt:0', 'decimal:0,2'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
