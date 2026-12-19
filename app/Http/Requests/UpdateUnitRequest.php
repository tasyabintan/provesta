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
            'type' => ['sometimes', 'required', 'string', 'in:Rumah Kos (Rukost),Rumah,Rumah Toko (Ruko)'],
            'location' => ['sometimes', 'required', 'string', 'min:5', 'max:255'],
            'sale_price' => ['sometimes', 'required', 'numeric', 'min:500000000', 'decimal:0,2'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}