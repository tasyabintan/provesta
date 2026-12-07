<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewScreeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('screenings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => ['required_if:status,rejected', 'nullable', 'string', 'max:2000'],
        ];
    }
}
