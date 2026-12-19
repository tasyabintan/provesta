<?php

namespace App\Http\Requests;

use App\Models\BudgetDetail;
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
        'cost_type' => [
            'required',
            'string',
            Rule::in(array_keys(BudgetDetail::COST_TYPES)),
        ],

        'unit_id' => [
            'nullable',
            'integer',
            Rule::exists('units', 'id')->whereNull('deleted_at'),
        ],

        'material_id' => [
            'exclude_unless:cost_type,material',
            'required',
            'integer',
            Rule::exists('materials', 'id')->whereNull('deleted_at'),
        ],

        'item_name' => [
            'exclude_if:cost_type,material',
            'required',
            'string',
            'min:10',
            'max:255',
        ],

        'unit_name' => [
            'exclude_if:cost_type,material',
            'required',
            'string',
            'min:2',
            'max:100',
        ],

        'work_component' => [
            'required',
            'string',
            'min:10',
            'max:255',
        ],

        'period' => [
            'nullable',
            'date_format:Y-m-d',
        ],

        'quantity' => [
            'required',
            'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',
            'numeric',
            'min:1',
        ],

        'unit_price' => [
            'exclude_if:cost_type,material',
            'required',
            'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/',
            'numeric',
            'gt:0',
        ],
    ];
}

    public function messages(): array
    {
        return [
            'cost_type.required' =>
                'Jenis biaya wajib dipilih.',

            'cost_type.in' =>
                'Jenis biaya tidak valid.',

            'unit_id.integer' =>
                'Unit pembebanan biaya tidak valid.',

            'unit_id.exists' =>
                'Unit pembebanan biaya tidak tersedia.',

            'material_id.required' =>
                'Material wajib dipilih.',

            'material_id.exists' =>
                'Material tidak tersedia dalam Data Material.',

            'item_name.required' =>
                'Nama komponen biaya wajib diisi.',

            'item_name.min' =>
                'Nama komponen biaya minimal 10 karakter.',

            'item_name.max' =>
                'Nama komponen maksimal 255 karakter.',

            'unit_name.required' =>
                'Satuan komponen biaya wajib diisi.',
            
            'unit_name.min' =>
                'Satuan minimal 2 karakter.',

            'unit_name.max' =>
                'Satuan maksimal 100 karakter.',

            'work_component.required' =>
                'Komponen pekerjaan minimal 10 karakter.',

            'work_component.max' =>
                'Komponen pekerjaan maksimal 255 karakter.',

            'period.max' =>
                'Periode harus menggunakan format YYYY-MM-DD.',

            'quantity.required' =>
                'Volume kebutuhan wajib diisi.',

            'quantity.regex' =>
                'Format volume tidak valid. Maksimal tiga angka desimal.',

            'quantity.gt' =>
                'Volume minimal 1.',

            'unit_price.required' =>
                'Estimasi harga satuan wajib diisi.',

            'unit_price.regex' =>
                'Format harga satuan tidak valid. Maksimal dua angka desimal.',

            'unit_price.gt' =>
                'Harga satuan harus lebih dari nol.',
        ];
    }
}