<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstallmentScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('installments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'installments' => ['required', 'array', 'min:1', 'max:120'],
            'installments.*.installment_number' => ['required', 'integer', 'min:1', 'distinct'],
            'installments.*.due_date' => ['required', 'date_format:Y-m-d'],
            'installments.*.amount' => ['required', 'regex:/^(0|[1-9][0-9]{0,13})(\\.[0-9]{1,2})?$/'],
        ];
    }
}
