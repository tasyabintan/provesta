<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('units.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code_token' => ['required', 'string'],
            'type' => ['required', 'string', 'in:Rumah Kos (Rukost),Rumah,Rumah Toko (Ruko)'],
            'location' => ['required', 'string', 'min:5', 'max:255'],
            'sale_price' => ['required', 'numeric', 'min:500000000', 'decimal:0,2'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            // Validasi status pembangunan unit
            'construction_status' => [
                'nullable',
                'string',
                'in:not_started,in_progress,completed'
            ],
        ];
    }
}