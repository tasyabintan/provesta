<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lepaskan foreign key sementara.
        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->dropForeign(['budget_detail_id']);

            }
        );

        // Mendukung biaya tambahan di luar RAB.
        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->unsignedBigInteger('budget_detail_id')
                    ->nullable()
                    ->change();

                $table->string('cost_type', 30)
                    ->default('material')
                    ->after('material_id');

                $table->string('item_name', 255)
                    ->nullable()
                    ->after('cost_type');

                $table->string('unit_name', 100)
                    ->nullable()
                    ->after('item_name');

                $table->string('work_component', 255)
                    ->nullable()
                    ->after('unit_name');

                $table->text('additional_reason')
                    ->nullable()
                    ->after('work_component');

            }
        );

        // Pasang kembali foreign key.
        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->foreign('budget_detail_id')
                    ->references('id')
                    ->on('budget_details')
                    ->restrictOnDelete();

            }
        );

        // Referensi bukti transaksi.
        Schema::table(
            'cost_realizations',
            function (Blueprint $table) {

                $table->string('reference_number', 255)
                    ->nullable()
                    ->after('realization_date');

            }
        );

        // Melengkapi snapshot data realisasi historis.
        // Tidak mengubah volume, harga, maupun nominal.

        DB::table('cost_realization_details')
            ->orderBy('id')
            ->chunkById(200, function ($realizations) {

                foreach ($realizations as $realization) {

                    $budgetDetail = DB::table('budget_details')
                        ->where(
                            'id',
                            $realization->budget_detail_id
                        )
                        ->first();

                    $material = $realization->material_id
                        ? DB::table('materials')
                            ->where(
                                'id',
                                $realization->material_id
                            )
                            ->first()
                        : null;

                    DB::table('cost_realization_details')
                        ->where('id', $realization->id)
                        ->update([

                            'cost_type' =>
                                $budgetDetail?->cost_type
                                ?? 'material',

                            'item_name' =>
                                $budgetDetail?->item_name
                                ?? $material?->name,

                            'unit_name' =>
                                $budgetDetail?->unit_name
                                ?? $material?->unit_name,

                            'work_component' =>
                                $budgetDetail?->work_component,

                        ]);
                }

            });
    }

    public function down(): void
    {
        // Cegah rollback jika biaya di luar RAB
        // sudah tercatat dalam database.

        if (
            DB::table('cost_realization_details')
                ->whereNull('budget_detail_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena terdapat realisasi biaya di luar RAB.'
            );
        }

        // Cegah penghapusan informasi referensi transaksi.

        if (
            DB::table('cost_realizations')
                ->whereNotNull('reference_number')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena terdapat referensi transaksi realisasi.'
            );
        }

        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->dropForeign(['budget_detail_id']);

            }
        );

        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->unsignedBigInteger('budget_detail_id')
                    ->nullable(false)
                    ->change();

                $table->dropColumn([

                    'cost_type',
                    'item_name',
                    'unit_name',
                    'work_component',
                    'additional_reason',

                ]);

            }
        );

        Schema::table(
            'cost_realization_details',
            function (Blueprint $table) {

                $table->foreign('budget_detail_id')
                    ->references('id')
                    ->on('budget_details')
                    ->restrictOnDelete();

            }
        );

        Schema::table(
            'cost_realizations',
            function (Blueprint $table) {

                $table->dropColumn('reference_number');

            }
        );
    }
};