<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('installment_number');
            $table->date('due_date');
            $table->decimal('amount',18,2);
            $table->string('status',30)->default('unpaid');
            $table->unique(['booking_id','installment_number']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_schedules');
    }
};
