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
            // Jenis biaya pembangunan.
            'cost_type' => [
                'required',
                'string',
                Rule::in(array_keys(BudgetDetail::COST_TYPES)),
            ],

            // NULL berarti biaya bersama proyek.
            'unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')
                    ->whereNull('deleted_at'),
            ],

            // Material hanya diperlukan untuk kategori Material.
            'material_id' => [
                'exclude_unless:cost_type,material',
                'required',
                'integer',
                Rule::exists('materials', 'id')
                    ->whereNull('deleted_at'),
            ],

            // Nama item manual untuk biaya nonmaterial.
            'item_name' => [
                'exclude_if:cost_type,material',
                'required',
                'string',
                'max:255',
            ],

            // Satuan manual untuk biaya nonmaterial.
            'unit_name' => [
                'exclude_if:cost_type,material',
                'required',
                'string',
                'max:100',
            ],

            // Kelompok pekerjaan pembangunan.
            'work_component' => [
                'required',
                'string',
                'max:255',
            ],

            // Periode komponen biaya.
            'period' => [
                'nullable',
                'string',
                'max:30',
            ],

            // Volume kebutuhan.
            'quantity' => [
                'required',
                'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',
                'numeric',
                'gt:0',
            ],

            // Harga material diambil dari database.
            // Harga nonmaterial diisi manual oleh Accounting.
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

            'item_name.max' =>
                'Nama komponen maksimal 255 karakter.',

            'unit_name.required' =>
                'Satuan komponen biaya wajib diisi.',

            'unit_name.max' =>
                'Satuan maksimal 100 karakter.',

            'work_component.required' =>
                'Komponen pekerjaan wajib diisi.',

            'work_component.max' =>
                'Komponen pekerjaan maksimal 255 karakter.',

            'period.max' =>
                'Periode maksimal 30 karakter.',

            'quantity.required' =>
                'Volume kebutuhan wajib diisi.',

            'quantity.regex' =>
                'Format volume tidak valid. Maksimal tiga angka desimal.',

            'quantity.gt' =>
                'Volume harus lebih dari nol.',

            'unit_price.required' =>
                'Estimasi harga satuan wajib diisi.',

            'unit_price.regex' =>
                'Format harga satuan tidak valid. Maksimal dua angka desimal.',

            'unit_price.gt' =>
                'Harga satuan harus lebih dari nol.',
        ];
    }
}