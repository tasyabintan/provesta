<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_purchases', function (Blueprint $table) {
            $table->foreignId('budget_id')
                ->nullable()
                ->constrained('budgets')
                ->restrictOnDelete();
        });

        Schema::table('material_purchase_details', function (Blueprint $table) {
            $table->string('budget_status', 30)->nullable();
            $table->text('additional_reason')->nullable();
            $table->decimal('budget_quantity', 18, 3)->nullable();
            $table->decimal('budget_amount', 18, 2)->nullable();
            $table->decimal('price_variance', 18, 2)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('material_purchases')
            ->whereNotNull('budget_id')->exists()) {
            throw new RuntimeException(
                'Pembelian terkait RAB sudah tersedia.'
            );
        }

        Schema::table('material_purchase_details', function (Blueprint $table) {
            $table->dropColumn([
                'budget_status',
                'additional_reason',
                'budget_quantity',
                'budget_amount',
                'price_variance',
            ]);
        });

        Schema::table('material_purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('budget_id');
        });
    }
};