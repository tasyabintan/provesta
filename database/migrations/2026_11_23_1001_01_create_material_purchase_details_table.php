<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_purchase_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity',18,3);
            $table->decimal('unit_price',18,2);
            $table->decimal('total_amount',18,2);
            $table->unique(
    ['material_purchase_id', 'material_id'],
    'mpd_purchase_material_unique'
);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_purchase_details');
    }
};
