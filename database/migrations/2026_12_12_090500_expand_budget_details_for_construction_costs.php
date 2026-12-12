<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_details', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
        });

        Schema::table('budget_details', function (Blueprint $table) {

            // Material tidak wajib untuk biaya nonmaterial.
            $table->unsignedBigInteger('material_id')
                ->nullable()
                ->change();

            // Kategori biaya pembangunan.
            $table->string('cost_type', 30)
                ->default('material')
                ->after('material_id');

            // Snapshot nama dan satuan komponen.
            $table->string('item_name', 255)
                ->nullable()
                ->after('cost_type');

            $table->string('unit_name', 100)
                ->nullable()
                ->after('item_name');

            // NULL berarti biaya bersama proyek.
            $table->foreignId('unit_id')
                ->nullable()
                ->after('budget_id')
                ->constrained('units')
                ->restrictOnDelete();
        });

        Schema::table('budget_details', function (Blueprint $table) {
            $table->foreign('material_id')
                ->references('id')
                ->on('materials')
                ->restrictOnDelete();
        });

        // Pertahankan data historis RAB sebelumnya.
        DB::transaction(function () {

            DB::table('budget_details')
                ->orderBy('id')
                ->chunkById(200, function ($details) {

                    foreach ($details as $detail) {

                        $material = DB::table('materials')
                            ->where('id', $detail->material_id)
                            ->first();

                        $budget = DB::table('budgets')
                            ->where('id', $detail->budget_id)
                            ->first();

                        DB::table('budget_details')
                            ->where('id', $detail->id)
                            ->update([
                                'cost_type' => 'material',
                                'item_name' => $material?->name,
                                'unit_name' => $material?->unit_name,
                                'unit_id' => $budget?->unit_id,
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        // Cegah rollback apabila sudah terdapat biaya nonmaterial.
        if (
            DB::table('budget_details')
                ->whereNull('material_id')
                ->orWhere('cost_type', '!=', 'material')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena sudah terdapat biaya nonmaterial.'
            );
        }

        Schema::table('budget_details', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
            $table->dropForeign(['unit_id']);
        });

        Schema::table('budget_details', function (Blueprint $table) {

            $table->dropColumn([
                'cost_type',
                'item_name',
                'unit_name',
                'unit_id',
            ]);

            $table->unsignedBigInteger('material_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('budget_details', function (Blueprint $table) {
            $table->foreign('material_id')
                ->references('id')
                ->on('materials')
                ->restrictOnDelete();
        });
    }
};