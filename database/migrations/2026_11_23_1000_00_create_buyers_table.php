<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('nik',20)->nullable()->unique();
            $table->string('phone',30);
            $table->string('email')->nullable();
            $table->string('gender',20)->nullable();
            $table->string('occupation')->nullable();
            $table->text('address')->nullable();
            $table->string('salary_slip_path')->nullable();
            $table->string('status',30)->default('active');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyers');
    }
};
