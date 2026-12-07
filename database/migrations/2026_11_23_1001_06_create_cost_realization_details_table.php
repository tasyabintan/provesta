<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_realization_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cost_realization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('budget_detail_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity',18,3);
            $table->decimal('unit_price',18,2);
            $table->decimal('total_amount',18,2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_realization_details');
    }
};
