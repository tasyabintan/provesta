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
        Schema::table('budgets', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        // RAB baru menggunakan relasi proyek pembangunan.
        // Unit ID lama tetap tersedia untuk data historis.
        Schema::table('budgets', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')
                ->nullable()
                ->change();
        });

        // Pasang kembali foreign key.
        Schema::table('budgets', function (Blueprint $table) {
            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Cegah rollback jika sudah ada RAB
        // yang menggunakan struktur proyek baru.
        if (
            DB::table('budgets')
                ->whereNull('unit_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena sudah terdapat RAB berbasis proyek pembangunan.'
            );
        }

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });
    }
};