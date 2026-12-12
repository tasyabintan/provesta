<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->foreignId('material_purchase_detail_id')
                ->nullable()
                ->after('material_id')
                ->constrained('material_purchase_details')
                ->restrictOnDelete();

            $table->string('payment_method', 30)
                ->nullable()
                ->after('cost_type');

        });
    }

    public function down(): void
    {
        $hasAccountingData = DB::table('cost_realization_details')
            ->where(function ($query) {
                $query->whereNotNull('material_purchase_detail_id')
                    ->orWhereNotNull('payment_method');
            })
            ->exists();

        if ($hasAccountingData) {
            throw new \RuntimeException(
                'Migration tidak dapat dibatalkan karena sudah terdapat data integrasi akuntansi.'
            );
        }

        Schema::table('cost_realization_details', function (Blueprint $table) {

            $table->dropForeign(['material_purchase_detail_id']);

            $table->dropColumn([
                'material_purchase_detail_id',
                'payment_method',
            ]);

        });
    }
};