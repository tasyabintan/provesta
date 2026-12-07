<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScreeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('screenings.own') || $this->user()?->can('screenings.manage');
    }

    public function rules(): array
    {
        return [
            'buyer_id' => ['nullable', 'integer', Rule::exists('buyers', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
