<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {

            $table->decimal('final_cost', 18, 2)
                ->nullable()
                ->after('sale_price');

            $table->timestamp('cost_finalized_at')
                ->nullable()
                ->after('final_cost');

            $table->date('construction_completed_date')
                ->nullable()
                ->after('construction_status');

            $table->string('completion_reference', 255)
                ->nullable()
                ->after('construction_completed_date');

            $table->foreignId('cost_finalized_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $hasFinalization = DB::table('units')
            ->where(function ($query) {

                $query->whereNotNull('final_cost')
                    ->orWhereNotNull('cost_finalized_at')
                    ->orWhereNotNull('construction_completed_date')
                    ->orWhereNotNull('completion_reference')
                    ->orWhereNotNull('cost_finalized_by');
            })
            ->exists();

        if ($hasFinalization) {
            throw new \RuntimeException(
                'Migration tidak dapat dibatalkan karena sudah terdapat data finalisasi biaya properti.'
            );
        }

        Schema::table('units', function (Blueprint $table) {

            $table->dropForeign(['cost_finalized_by']);

            $table->dropColumn([
                'final_cost',
                'cost_finalized_at',
                'construction_completed_date',
                'completion_reference',
                'cost_finalized_by',
            ]);
        });
    }
};