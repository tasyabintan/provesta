<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operating_expenses', function (Blueprint $table) {

            $table->id();

            $table->string('expense_number')->unique();

            $table->date('expense_date')->index();

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->decimal('amount', 18, 2);

            $table->string('payment_method', 30);

            $table->string('reference_number', 255);

            $table->text('description');

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (
            Schema::hasTable('operating_expenses')
            && DB::table('operating_expenses')->exists()
        ) {
            throw new RuntimeException(
                'Tabel sudah memiliki transaksi.'
            );
        }

        Schema::dropIfExists('operating_expenses');
    }
};