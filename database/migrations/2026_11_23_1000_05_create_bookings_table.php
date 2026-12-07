<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('booking_number')->unique();
            $table->date('booking_date');
            $table->decimal('agreed_price',18,2);
            $table->decimal('planned_dp',18,2)->default(0);
            $table->string('status',30)->default('draft');
            $table->text('notes')->nullable();
            $table->index(['unit_id','status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
