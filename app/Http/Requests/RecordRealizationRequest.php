<?php

namespace App\Http\Requests;

use App\Models\BudgetDetail;
use App\Models\CostRealizationDetail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordRealizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('realizations.manage')
            ?? false;
    }

    /*
    |--------------------------------------------------------------------------
    | KOMPATIBILITAS INPUT LAMA
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $details = $this->input('details');

        if (!is_array($details)) {
            return;
        }

        foreach ($details as $index => $line) {

            if (!is_array($line)) {
                continue;
            }

            if (
                !array_key_exists('source_type', $line)
                && !empty($line['budget_detail_id'])
            ) {
                $details[$index]['source_type'] =
                    'budgeted';
            }
        }

        $this->merge([
            'details' => $details,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ATURAN VALIDASI
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | INFORMASI RAB DAN TRANSAKSI
            |--------------------------------------------------------------------------
            */

            'budget_id' => [
                'required',
                'integer',
                Rule::exists('budgets', 'id')
                    ->where('status', 'approved')
                    ->where('is_locked', true),
            ],

            'realization_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'reference_number' => [
                'required',
                'string',
                'min:10',
                'max:15',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:80',
            ],

            /*
            |--------------------------------------------------------------------------
            | RINCIAN REALISASI
            |--------------------------------------------------------------------------
            */

            'details' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'details.*' => [
                'required',
                'array',
            ],

            'details.*.source_type' => [
                'required',
                Rule::in([
                    'budgeted',
                    'unbudgeted',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | KOMPONEN SESUAI RAB
            |--------------------------------------------------------------------------
            */

            'details.*.budget_detail_id' => [
                'exclude_unless:details.*.source_type,budgeted',
                'required',
                'integer',
                Rule::exists('budget_details', 'id')
                    ->where(
                        'budget_id',
                        $this->integer('budget_id')
                    ),
            ],

            /*
            |--------------------------------------------------------------------------
            | KOMPONEN DI LUAR RAB
            |--------------------------------------------------------------------------
            */

            'details.*.cost_type' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'required',
                Rule::in(
                    array_keys(BudgetDetail::COST_TYPES)
                ),
            ],

            'details.*.unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')
                    ->whereNull('deleted_at'),
            ],

            'details.*.material_id' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'exclude_unless:details.*.cost_type,material',
                'required',
                'integer',
                Rule::exists('materials', 'id')
                    ->whereNull('deleted_at'),
            ],

            'details.*.item_name' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'exclude_if:details.*.cost_type,material',
                'required',
                'string',
                'max:255',
            ],

            'details.*.unit_name' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'exclude_if:details.*.cost_type,material',
                'required',
                'string',
                'max:100',
            ],

            'details.*.work_component' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'required',
                'string',
                'max:255',
            ],

            'details.*.additional_reason' => [
                'exclude_unless:details.*.source_type,unbudgeted',
                'required',
                'string',
                'max:2000',
            ],

            /*
            |--------------------------------------------------------------------------
            | SUMBER PEMBELIAN MATERIAL
            |--------------------------------------------------------------------------
            */

            // Kewajiban memilih sumber pembelian ditentukan
            // kembali berdasarkan kategori biaya aktual
            // oleh RealizationJournalService.

            'details.*.material_purchase_detail_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'material_purchase_details',
                    'id'
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | METODE PEMBAYARAN NONMATERIAL
            |--------------------------------------------------------------------------
            */

            'details.*.payment_method' => [
                'nullable',
                Rule::in(
                    array_keys(
                        CostRealizationDetail::PAYMENT_METHODS
                    )
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | KONFIRMASI KAPITALISASI
            |--------------------------------------------------------------------------
            */

            'details.*.capitalization_confirmed' => [
                'nullable',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | VOLUME DAN HARGA AKTUAL
            |--------------------------------------------------------------------------
            */

            'details.*.quantity' => [
                'required',
                'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',
                'numeric',
                'gt:0',
            ],

            // Harga material akan ditentukan ulang oleh
            // service berdasarkan biaya perolehan pembelian.

            'details.*.unit_price' => [
                'nullable',
                'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,2})?$/',
                'numeric',
                'min:10000',
                'max:999999999',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PESAN VALIDASI
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'budget_id.required' =>
                'Pilih RAB pembangunan terlebih dahulu.',

            'budget_id.exists' =>
                'Realisasi hanya dapat dicatat pada RAB yang telah disetujui Owner.',

            'realization_date.required' =>
                'Tanggal realisasi wajib diisi.',

            'realization_date.date_format' =>
                'Format tanggal realisasi tidak valid.',

            'realization_date.before_or_equal' =>
                'Tanggal realisasi tidak boleh melebihi hari ini.',

            'reference_number.required' =>
                'Nomor referensi atau bukti transaksi wajib diisi.',

            'reference_number.min' =>
                'Nomor referensi minimal 10 karakter.',

            'reference_number.max' =>
                'Nomor referensi maksimal 15 karakter.',

            'notes.max' =>
                'Catatan maksimal 50 karakter.',
            
            'details.required' =>
                'Tambahkan minimal satu rincian biaya.',

            'details.min' =>
                'Tambahkan minimal satu rincian biaya.',

            'details.max' =>
                'Maksimal 100 rincian dalam satu transaksi.',

            'details.*.source_type.required' =>
                'Sumber komponen biaya wajib dipilih.',

            'details.*.source_type.in' =>
                'Sumber komponen biaya tidak valid.',

            'details.*.budget_detail_id.required' =>
                'Komponen RAB wajib dipilih.',

            'details.*.budget_detail_id.exists' =>
                'Komponen tidak ditemukan dalam RAB yang dipilih.',

            'details.*.cost_type.required' =>
                'Kategori biaya tambahan wajib dipilih.',

            'details.*.cost_type.in' =>
                'Kategori biaya tidak valid.',

            'details.*.unit_id.exists' =>
                'Unit pembebanan tidak tersedia.',

            'details.*.material_id.required' =>
                'Material tambahan wajib dipilih.',

            'details.*.material_id.exists' =>
                'Material tidak tersedia dalam Data Material.',

            'details.*.item_name.required' =>
                'Nama biaya tambahan wajib diisi.',

            'details.*.item_name.max' =>
                'Nama biaya maksimal 255 karakter.',

            'details.*.unit_name.required' =>
                'Satuan biaya tambahan wajib diisi.',

            'details.*.unit_name.max' =>
                'Satuan biaya maksimal 100 karakter.',

            'details.*.work_component.required' =>
                'Komponen pekerjaan wajib diisi.',

            'details.*.work_component.max' =>
                'Komponen pekerjaan maksimal 255 karakter.',

            'details.*.additional_reason.required' =>
                'Jelaskan alasan kebutuhan biaya tambahan.',

            'details.*.additional_reason.max' =>
                'Alasan biaya tambahan maksimal 2000 karakter.',

            'details.*.material_purchase_detail_id.integer' =>
                'Referensi pembelian material tidak valid.',

            'details.*.material_purchase_detail_id.exists' =>
                'Rincian pembelian material tidak ditemukan.',

            'details.*.payment_method.in' =>
                'Metode pembayaran biaya tidak valid.',

            'details.*.capitalization_confirmed.boolean' =>
                'Konfirmasi kapitalisasi biaya tidak valid.',

            'details.*.quantity.required' =>
                'Volume aktual wajib diisi.',

            'details.*.quantity.regex' =>
                'Format volume tidak valid. Maksimal tiga angka desimal.',

            'details.*.quantity.numeric' =>
                'Volume aktual harus berupa angka.',

            'details.*.quantity.gt' =>
                'Volume aktual harus lebih dari nol.',

            'details.*.unit_price.regex' =>
                'Format harga tidak valid. Maksimal dua angka desimal.',

            'details.*.unit_price.numeric' =>
                'Harga satuan harus berupa angka.',

            'details.*.unit_price.max' =>
                'Harga satuan maksimal Rp999.999.999',

            'details.*.unit_price.min' =>
                'Harga satuan minimal Rp10.000',
        ];
    }
}