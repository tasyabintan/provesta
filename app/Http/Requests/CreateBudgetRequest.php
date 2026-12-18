<?php

namespace App\Http\Requests;

use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('budgets.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'project_name' => [
                'required',
                'string',
                'min:10',
                'max:50',
            ],

            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],

            'unit_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'unit_ids.*' => [
                'bail',
                'required',
                'integer',
                'distinct',

                Rule::exists('units', 'id')
                    ->whereNull('deleted_at')
                    ->whereIn('construction_status', [
                        'not_started',
                        'in_progress',
                    ]),

                function ($attribute, $value, $fail) {
                    $eligible = Unit::eligibleForBudget()
                        ->whereKey($value)
                        ->exists();

                    if (!$eligible) {
                        $fail(
                            'Unit sudah terikat RAB sebelumnya atau tidak memenuhi syarat pembangunan.'
                        );
                    }
                },
            ],

            'notes' => [
                'nullable',
                'string',
                'max:80',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'project_name.required' =>
                'Nama proyek pembangunan wajib diisi.',

            'project_name.max' =>
                'Nama proyek maksimal 50 karakter.',
            'project_name.min' =>
                'Nama proyek minimal 10 karakter.',
            'start_date.required' =>
                'Tanggal mulai pembangunan wajib diisi.',

            'start_date.date_format' =>
                'Format tanggal mulai tidak valid.',

            'end_date.required' =>
                'Target selesai pembangunan wajib diisi.',

            'end_date.date_format' =>
                'Format tanggal selesai tidak valid.',

            'end_date.after_or_equal' =>
                'Target selesai tidak boleh sebelum tanggal mulai pembangunan.',

            'unit_ids.required' =>
                'Pilih minimal satu unit pembangunan.',

            'unit_ids.array' =>
                'Format pemilihan unit tidak valid.',

            'unit_ids.min' =>
                'Pilih minimal satu unit pembangunan.',

            'unit_ids.*.required' =>
                'Unit pembangunan wajib dipilih.',

            'unit_ids.*.integer' =>
                'Pilihan unit tidak valid.',

            'unit_ids.*.distinct' =>
                'Unit yang sama tidak boleh dipilih lebih dari satu kali.',

            'unit_ids.*.exists' =>
                'Unit tidak tersedia atau status pembangunannya tidak memenuhi syarat.',

            'notes.max' =>
                'Catatan maksimal 80 karakter.',
        ];
    }
}