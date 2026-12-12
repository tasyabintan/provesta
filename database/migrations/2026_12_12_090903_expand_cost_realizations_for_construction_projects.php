<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Lepaskan foreign key sementara.
        Schema::table('cost_realizations', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        Schema::table('cost_realization_details', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
        });

        // 2. Realisasi dapat mencakup biaya bersama proyek.
        Schema::table('cost_realizations', function (Blueprint $table) {

            $table->unsignedBigInteger('unit_id')
                ->nullable()
                ->change();
        });

        // 3. Mendukung realisasi biaya nonmaterial.
        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->unsignedBigInteger('material_id')
                ->nullable()
                ->change();

            // Unit tujuan pembebanan biaya aktual.
            // NULL berarti biaya bersama proyek.
            $table->foreignId('unit_id')
                ->nullable()
                ->after('budget_detail_id')
                ->constrained('units')
                ->restrictOnDelete();
        });

        // 4. Pasang kembali foreign key.
        Schema::table('cost_realizations', function (Blueprint $table) {

            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });

        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->foreign('material_id')
                ->references('id')
                ->on('materials')
                ->restrictOnDelete();
        });

        // 5. Pertahankan pembebanan unit realisasi historis.
        DB::transaction(function () {

            DB::table('cost_realization_details')
                ->orderBy('id')
                ->chunkById(200, function ($details) {

                    foreach ($details as $detail) {

                        $realization = DB::table('cost_realizations')
                            ->where('id', $detail->cost_realization_id)
                            ->first();

                        DB::table('cost_realization_details')
                            ->where('id', $detail->id)
                            ->update([
                                'unit_id' => $realization?->unit_id,
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        // Cegah rollback apabila sudah terdapat data
        // yang tidak kompatibel dengan struktur lama.
        if (
            DB::table('cost_realizations')
                ->whereNull('unit_id')
                ->exists()
            ||
            DB::table('cost_realization_details')
                ->whereNull('material_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena terdapat realisasi biaya proyek atau nonmaterial.'
            );
        }

        // Cegah hilangnya pembebanan unit yang berbeda
        // dari unit pada header realisasi.
        if (
            DB::table('cost_realization_details as d')
                ->join(
                    'cost_realizations as r',
                    'r.id',
                    '=',
                    'd.cost_realization_id'
                )
                ->where(function ($query) {
                    $query->whereNull('d.unit_id')
                        ->orWhereColumn('d.unit_id', '!=', 'r.unit_id');
                })
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena terdapat pembebanan biaya lintas unit atau biaya bersama.'
            );
        }

        Schema::table('cost_realization_details', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropForeign(['material_id']);
        });

        Schema::table('cost_realizations', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->dropColumn('unit_id');

            $table->unsignedBigInteger('material_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('cost_realizations', function (Blueprint $table) {

            $table->unsignedBigInteger('unit_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('cost_realizations', function (Blueprint $table) {

            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });

        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->foreign('material_id')
                ->references('id')
                ->on('materials')
                ->restrictOnDelete();
        });
    }
};