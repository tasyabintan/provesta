<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'installment_schedule_id' => ['required', 'integer', 'exists:installment_schedules,id'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'regex:/^[1-9][0-9]{0,13}(\\.[0-9]{1,2})?$|^0\\.[0-9]{0,1}[1-9]$/'],
            'payment_type' => ['required', Rule::in(['dp', 'installment', 'settlement'])],
            'payment_method' => ['required', Rule::in(['transfer', 'cash'])],
            'reference_number' => ['nullable', 'string', 'max:255', 'required_if:payment_method,transfer'],
        ];
    }
}
